<?php

declare(strict_types=1);

namespace App\Actions\Invoice;

use App\Contracts\Stripe\StripeServiceInterface;
use App\Exceptions\InvoicePaymentInProgressException;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Stripe\PaymentIntentSynchronizer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Stripe\Exception\ApiErrorException;
use Stripe\PaymentIntent;

/**
 * 振込の入金記録と、請求書のキャンセルを行う。
 *
 * 顧客が支払い画面を開いたままだと、記録後にカードでも支払えてしまう。
 * 二重払いを防ぐため、先にStripe側の決済を取り消してから請求書を更新する。
 */
final class CloseInvoiceAction
{
    public function __construct(
        private readonly StripeServiceInterface $stripeService,
        private readonly PaymentIntentSynchronizer $paymentIntentSynchronizer,
    ) {}

    /**
     * @throws InvoicePaymentInProgressException
     * @throws ApiErrorException
     */
    public function markAsPaid(Invoice $invoice, Carbon $paidAt): void
    {
        $this->close($invoice, 'markAsPaid', [
            'status' => Invoice::STATUS_PAID,
            'paid_at' => $paidAt,
        ]);
    }

    /**
     * @throws InvoicePaymentInProgressException
     * @throws ApiErrorException
     */
    public function cancel(Invoice $invoice): void
    {
        $this->close($invoice, 'cancel', [
            'status' => Invoice::STATUS_CANCELED,
            'canceled_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function close(Invoice $invoice, string $ability, array $attributes): void
    {
        $canceledIntents = $this->cancelOpenPaymentIntents($invoice);

        DB::transaction(function () use ($invoice, $ability, $attributes, $canceledIntents): void {
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            Gate::authorize($ability, $locked);

            foreach ($locked->payments()->lockForUpdate()->get() as $payment) {
                $paymentIntent = $canceledIntents[$payment->stripe_payment_intent_id] ?? null;

                if ($paymentIntent !== null) {
                    $payment = $this->paymentIntentSynchronizer->sync($payment, $paymentIntent);
                }

                // Stripeとの通信中に、新しい決済が始まった場合もここで止める。
                if (! $payment->isCanceled()) {
                    throw new InvoicePaymentInProgressException;
                }
            }

            $locked->fill($attributes)->save();
        });
    }

    /**
     * @return array<string, PaymentIntent>
     */
    private function cancelOpenPaymentIntents(Invoice $invoice): array
    {
        $canceled = [];
        $openPayments = $invoice->payments()->whereIn('status', Payment::OPEN_STATUSES)->get();

        foreach ($openPayments as $payment) {
            $id = $payment->stripe_payment_intent_id;
            $paymentIntent = $this->stripeService->retrievePaymentIntent($id);

            if (in_array($paymentIntent->status, [Payment::STATUS_PROCESSING, Payment::STATUS_SUCCEEDED], true)) {
                throw new InvoicePaymentInProgressException;
            }

            $canceled[$id] = $paymentIntent->status === Payment::STATUS_CANCELED
                ? $paymentIntent
                : $this->stripeService->cancelPaymentIntent($id, "cancel-{$id}");
        }

        return $canceled;
    }
}
