<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Contracts\Stripe\StripeServiceInterface;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Stripe\PaymentIntentSynchronizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Ramsey\Uuid\Uuid;
use Stripe\PaymentIntent;

/**
 * 請求書のPaymentIntentを準備する。
 *
 * Stripeとの通信中はDBロックを持たない。代わりに「請求書ID＋試行回数」から
 * 毎回同じ冪等性キーを作るので、同時に実行されてもStripe側のPaymentIntentは1件になる。
 */
final class CreateInvoicePaymentIntentAction
{
    private const MIN_AMOUNT = 50;

    private const MAX_AMOUNT = 99_999_999;

    public function __construct(
        private readonly StripeServiceInterface $stripeService,
        private readonly PaymentIntentSynchronizer $paymentIntentSynchronizer,
    ) {}

    /**
     * @return array{payment: Payment, payment_intent: PaymentIntent, reused: bool}
     */
    public function execute(Invoice $invoice): array
    {
        if (! $invoice->exists) {
            throw new InvalidArgumentException('保存されていない請求書は決済できません。');
        }

        $openPayment = $this->inspect($invoice)['open_payment'];

        if ($openPayment instanceof Payment) {
            $result = $this->reuse($invoice, $openPayment);

            if ($result !== null) {
                return $result;
            }
        }

        // 直前の決済がStripe側でキャンセル済みだった場合に備え、試行回数を数え直す。
        return $this->create($invoice, $this->inspect($invoice)['attempt']);
    }

    /**
     * 支払える請求書かを確認し、続きから使える決済と次の試行回数を返す。
     *
     * @return array{open_payment: Payment|null, attempt: int}
     */
    private function inspect(Invoice $invoice): array
    {
        return DB::transaction(function () use ($invoice): array {
            $locked = $this->lockPayableInvoice($invoice);

            return [
                'open_payment' => $locked->payments()
                    ->whereIn('status', Payment::OPEN_STATUSES)
                    ->latest('id')
                    ->first(),
                'attempt' => $locked->payments()->count() + 1,
            ];
        });
    }

    /**
     * 支払い途中の決済を再利用する。キャンセル済みで使えなければnullを返す。
     *
     * @return array{payment: Payment, payment_intent: PaymentIntent, reused: bool}|null
     */
    private function reuse(Invoice $invoice, Payment $payment): ?array
    {
        $paymentIntent = $this->stripeService
            ->retrievePaymentIntent($payment->stripe_payment_intent_id);

        $payment = DB::transaction(function () use ($invoice, $payment, $paymentIntent): Payment {
            $lockedInvoice = $this->lockPayableInvoice($invoice);
            $lockedPayment = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if (! $lockedPayment->matchesInvoice($lockedInvoice)) {
                throw new LogicException('決済と請求書の紐付けが一致しません。');
            }

            $this->ensurePaymentIntentMatches($paymentIntent, $lockedInvoice);

            return $this->paymentIntentSynchronizer->sync($lockedPayment, $paymentIntent);
        });

        if ($payment->isCanceled()) {
            return null;
        }

        if ($payment->isSucceeded()) {
            throw new LogicException('この請求書の支払いはすでに完了しています。');
        }

        return ['payment' => $payment, 'payment_intent' => $paymentIntent, 'reused' => true];
    }

    /**
     * @return array{payment: Payment, payment_intent: PaymentIntent, reused: bool}
     */
    private function create(Invoice $invoice, int $attempt): array
    {
        $idempotencyKey = $this->idempotencyKey($invoice, $attempt);
        $description = Str::limit("請求書 {$invoice->invoice_number}：{$invoice->title}", 500, '');
        $metadata = [
            'payment_type' => 'invoice',
            'invoice_id' => (string) $invoice->getKey(),
        ];

        $paymentIntent = $this->stripeService->createPaymentIntent(
            amount: (int) $invoice->total_amount,
            currency: strtolower($invoice->currency),
            description: $description,
            metadata: $metadata,
            idempotencyKey: $idempotencyKey,
        );

        return DB::transaction(function () use ($invoice, $paymentIntent, $idempotencyKey, $description, $metadata): array {
            // 通信中に入金済み・キャンセルになった請求書では、決済画面を開かせない。
            $locked = $this->lockPayableInvoice($invoice);

            $this->ensurePaymentIntentMatches($paymentIntent, $locked);

            // 同時に実行された別のリクエストが、先に同じ決済を保存している場合がある。
            $existing = $locked->payments()
                ->where('stripe_payment_intent_id', $paymentIntent->id)
                ->first();

            if ($existing instanceof Payment) {
                return ['payment' => $existing, 'payment_intent' => $paymentIntent, 'reused' => true];
            }

            $payment = new Payment([
                'project_id' => $locked->project_id,
                'stripe_payment_intent_id' => $paymentIntent->id,
                'idempotency_key' => $idempotencyKey,
                'amount' => (int) $paymentIntent->amount,
                'currency' => strtolower((string) $paymentIntent->currency),
                'status' => (string) $paymentIntent->status,
                'description' => $description,
                'metadata' => $metadata,
            ]);

            $payment->user_id = $locked->user_id;
            $locked->payments()->save($payment);

            return ['payment' => $payment->refresh(), 'payment_intent' => $paymentIntent, 'reused' => false];
        });
    }

    private function lockPayableInvoice(Invoice $invoice): Invoice
    {
        $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

        if (! $locked->isPayable()) {
            throw new LogicException('この請求書は現在支払いできません。');
        }

        // Webhookの反映が遅れていても、二重に支払わせない。
        if ($locked->payments()->where('status', Payment::STATUS_SUCCEEDED)->exists()) {
            throw new LogicException('この請求書には成功済みの決済があります。');
        }

        if ($locked->total_amount < self::MIN_AMOUNT || $locked->total_amount > self::MAX_AMOUNT) {
            throw new InvalidArgumentException('請求金額が許可された決済範囲外です。');
        }

        return $locked;
    }

    private function ensurePaymentIntentMatches(PaymentIntent $paymentIntent, Invoice $invoice): void
    {
        if (! $invoice->matchesAmount((int) $paymentIntent->amount, (string) $paymentIntent->currency)) {
            throw new LogicException('Stripeと請求書の決済情報が一致しません。');
        }
    }

    private function idempotencyKey(Invoice $invoice, int $attempt): string
    {
        return Uuid::uuid5(
            Uuid::NAMESPACE_URL,
            sprintf('clientwork-manager:invoice-payment:%d:attempt:%d', $invoice->getKey(), $attempt),
        )->toString();
    }
}
