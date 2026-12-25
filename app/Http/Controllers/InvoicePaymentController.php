<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Payment\CreateInvoicePaymentIntentAction;
use App\Exceptions\StripeNotConfiguredException;
use App\Models\Invoice;
use App\Services\Stripe\InvoiceCheckoutResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use LogicException;
use Stripe\Exception\ApiErrorException;

/**
 * 顧客がログインせずに開く請求書ページ。
 *
 * 認可の代わりに、推測できないpublic_tokenで請求書を特定する。
 */
final class InvoicePaymentController extends Controller
{
    public function show(string $publicToken, InvoiceCheckoutResolver $resolver): Response
    {
        $invoice = $this->findPublished($publicToken);

        // 共有端末や検索エンジンに請求内容を残さない。
        return response()
            ->view('invoice-payments.show', [
                'invoice' => $invoice,
                'checkout' => $resolver->resolve($invoice),
                'returnUrl' => route('invoice-payments.result', ['publicToken' => $publicToken]),
            ])
            ->header('Cache-Control', 'no-store, private, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function store(string $publicToken, CreateInvoicePaymentIntentAction $action): RedirectResponse
    {
        $invoice = $this->findPublished($publicToken);

        if (! $invoice->isPayable()) {
            return $this->redirectToInvoice($publicToken);
        }

        try {
            // 金額はリクエストから受け取らず、保存済みの請求書から決める。
            $result = $action->execute($invoice);
        } catch (InvalidArgumentException|LogicException|ApiErrorException|StripeNotConfiguredException $exception) {
            return $this->redirectToInvoice($publicToken)
                ->with('error', $this->failureMessage($invoice, $exception));
        }

        return $this->redirectToInvoice($publicToken)->with('success', $result['reused']
            ? '作成済みの決済情報を再表示します。'
            : '決済フォームを準備しました。');
    }

    /**
     * Stripeでの手続き後に戻るページ。
     *
     * 戻ってきただけでは入金とみなさず、請求書の更新はWebhookだけが行う。
     * Stripeが付けたclient_secretなどのクエリも引き継がない。
     */
    public function result(string $publicToken): RedirectResponse
    {
        $this->findPublished($publicToken);

        return $this->redirectToInvoice($publicToken)
            ->with('success', '決済結果を確認しています。入金状況が反映されるまで、少しお待ちください。');
    }

    /**
     * 下書きは顧客に発行していないため、存在も知らせず404にする。
     */
    private function findPublished(string $publicToken): Invoice
    {
        return Invoice::query()
            ->where('public_token', $publicToken)
            ->where('status', '!=', Invoice::STATUS_DRAFT)
            ->firstOrFail();
    }

    private function redirectToInvoice(string $publicToken): RedirectResponse
    {
        return redirect()->route('invoice-payments.show', ['publicToken' => $publicToken]);
    }

    private function failureMessage(
        Invoice $invoice,
        InvalidArgumentException|LogicException|ApiErrorException|StripeNotConfiguredException $exception,
    ): string {
        // Stripeの応答には決済情報が含まれうるため、本文は記録しない。
        $context = ['invoice_id' => $invoice->getKey(), 'exception' => $exception::class];

        if ($exception instanceof ApiErrorException) {
            Log::error('請求書決済のPaymentIntent準備に失敗しました。', [
                ...$context,
                'stripe_code' => $exception->getStripeCode(),
                'stripe_request_id' => $exception->getRequestId(),
                'http_status' => $exception->getHttpStatus(),
            ]);

            return '決済サービスとの通信に失敗しました。時間を置いて、もう一度お試しください。';
        }

        if ($exception instanceof StripeNotConfiguredException) {
            Log::error('Stripeが設定されていません。', $context);

            return '現在、オンライン決済を利用できません。請求元へお問い合わせください。';
        }

        if ($exception instanceof InvalidArgumentException) {
            Log::warning('請求書決済の金額を検証できませんでした。', $context);

            return '請求内容を確認できないため、オンライン決済を利用できません。請求元へお問い合わせください。';
        }

        Log::notice('請求書決済を開始できない状態です。', $context);

        return '現在の請求書状態では、新しい決済を開始できません。画面を再読み込みして状況をご確認ください。';
    }
}
