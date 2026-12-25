<?php

declare(strict_types=1);

namespace App\Services\Stripe;

use App\Contracts\Stripe\StripeServiceInterface;
use App\Exceptions\StripeNotConfiguredException;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;

/**
 * 公開請求書ページを開いた時点の、決済の状態を調べる。
 *
 * 閲覧だけで決済履歴が増えないよう、ここではPaymentIntentを新しく作らない。
 */
final class InvoiceCheckoutResolver
{
    private const MISMATCH = '決済情報の整合性を確認できませんでした。請求元へお問い合わせください。';

    private const PAYABLE_STATUSES = [
        Payment::STATUS_REQUIRES_PAYMENT_METHOD,
        Payment::STATUS_REQUIRES_CONFIRMATION,
    ];

    public function __construct(
        private readonly StripeServiceInterface $stripeService,
    ) {}

    public function resolve(Invoice $invoice): InvoiceCheckout
    {
        if (! $invoice->isPayable()) {
            return InvoiceCheckout::notStarted();
        }

        $payment = $invoice->payments()
            ->whereIn('status', [...Payment::OPEN_STATUSES, Payment::STATUS_SUCCEEDED])
            ->latest('id')
            ->first();

        if ($payment === null) {
            return InvoiceCheckout::notStarted();
        }

        $context = ['invoice_id' => $invoice->getKey(), 'payment_id' => $payment->getKey()];

        if (! $payment->matchesInvoice($invoice)) {
            Log::critical('公開請求書と決済情報の紐付けが一致しません。', $context);

            return InvoiceCheckout::failed($payment, self::MISMATCH);
        }

        try {
            $paymentIntent = $this->stripeService->retrievePaymentIntent($payment->stripe_payment_intent_id);
        } catch (StripeNotConfiguredException $exception) {
            report($exception);

            return InvoiceCheckout::failed($payment, '現在、オンライン決済を利用できません。請求元へお問い合わせください。');
        } catch (ApiErrorException $exception) {
            Log::error('公開請求書画面でPaymentIntentを取得できませんでした。', [
                ...$context,
                'exception' => $exception::class,
                'stripe_code' => $exception->getStripeCode(),
                'stripe_request_id' => $exception->getRequestId(),
                'http_status' => $exception->getHttpStatus(),
            ]);

            return InvoiceCheckout::failed($payment, '決済情報を取得できませんでした。時間を置いて、画面を再読み込みしてください。');
        }

        if (
            $paymentIntent->id !== $payment->stripe_payment_intent_id
            || ! $invoice->matchesAmount((int) $paymentIntent->amount, (string) $paymentIntent->currency)
        ) {
            Log::critical('Stripeと公開請求書の決済情報が一致しません。', $context);

            return InvoiceCheckout::failed($payment, self::MISMATCH);
        }

        $status = (string) $paymentIntent->status;

        if (! in_array($status, self::PAYABLE_STATUSES, true)) {
            return InvoiceCheckout::waiting($payment, $status);
        }

        $clientSecret = $paymentIntent->client_secret;

        if (! is_string($clientSecret) || $clientSecret === '') {
            Log::error('公開請求書のPaymentIntentにclient_secretがありません。', $context);

            return InvoiceCheckout::failed($payment, '決済フォームを準備できませんでした。画面を再読み込みしてください。');
        }

        $publicKey = $this->publicKey();

        if ($publicKey === null) {
            Log::error('公開請求書用のStripe公開鍵が正しくありません。', $context);

            return InvoiceCheckout::failed($payment, '現在、オンライン決済を利用できません。時間を置いて再度お試しください。');
        }

        return InvoiceCheckout::ready($payment, $status, $clientSecret, $publicKey);
    }

    /**
     * 開発環境で本番の鍵を使わないよう、テスト用の鍵だけを許可する。
     */
    private function publicKey(): ?string
    {
        $key = config('services.stripe.key');
        $prefix = app()->environment('local', 'testing') ? 'pk_test_' : 'pk_';

        return is_string($key) && str_starts_with($key, $prefix) ? $key : null;
    }
}
