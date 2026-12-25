<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Invoice\SendInvoiceAction;
use App\Exceptions\InvoiceAlreadySendingException;
use App\Exceptions\MissingInvoicePdfFieldsException;
use App\Http\Requests\SendInvoiceRequest;
use App\Models\Invoice;
use App\Services\InvoicePdfService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

final class InvoiceMailController extends Controller
{
    /**
     * 請求書メールの送信画面を表示します。
     */
    public function create(
        Invoice $invoice,
        InvoicePdfService $invoicePdfService
    ): View|RedirectResponse {
        $this->authorize('send', $invoice);

        $missingFields = $invoicePdfService
            ->missingRequiredFields($invoice);

        if ($missingFields !== []) {
            return $this->redirectWithMissingFields(
                $invoice,
                $missingFields
            );
        }

        return view('invoices.send', [
            'invoice' => $invoice,
            'recipientEmail' => $invoice->billing_email,
            'mailSubject' => $this->defaultSubject($invoice),
            'messageBody' => $this->defaultMessageBody($invoice),
        ]);
    }

    /**
     * 請求書PDFを添付してメールを送信します。
     */
    public function store(
        SendInvoiceRequest $request,
        Invoice $invoice,
        SendInvoiceAction $sendInvoiceAction,
    ): RedirectResponse {
        $this->authorize('send', $invoice);

        try {
            $isFirstSend = $sendInvoiceAction->execute($invoice, $request->validated());
        } catch (MissingInvoicePdfFieldsException $exception) {
            return $this->redirectWithMissingFields($invoice, $exception->missingFields);
        } catch (InvoiceAlreadySendingException $exception) {
            return $this->backWithMailError($exception->getMessage());
        } catch (AuthorizationException|ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->backWithMailError('メールを送信できませんでした。時間をおいて再度お試しください。');
        }

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', $isFirstSend
                ? '請求書をメールで送信しました。'
                : '請求書をメールで再送しました。');
    }

    private function backWithMailError(string $message): RedirectResponse
    {
        return back()->withInput()->withErrors(['mail' => $message]);
    }

    /**
     * メール件名の初期値を作成します。
     */
    private function defaultSubject(Invoice $invoice): string
    {
        return sprintf(
            '【請求書】%s %s',
            $invoice->invoice_number,
            $invoice->title
        );
    }

    /**
     * メール本文の初期値を作成します。
     */
    private function defaultMessageBody(Invoice $invoice): string
    {
        $dueDate = $invoice->due_date?->format('Y年n月j日')
            ?? '指定の期日';

        return implode("\n", [
            '平素よりお世話になっております。',
            '',
            sprintf(
                '請求書「%s」をお送りします。',
                $invoice->title
            ),
            sprintf(
                '添付PDFをご確認のうえ、%sまでにお支払いをお願いいたします。',
                $dueDate
            ),
            '',
            'ご不明な点がございましたら、お知らせください。',
        ]);
    }

    /**
     * PDF生成に必要な情報不足を案内します。
     *
     * @param  array<int, string>  $missingFields
     */
    private function redirectWithMissingFields(
        Invoice $invoice,
        array $missingFields
    ): RedirectResponse {
        return redirect()
            ->route('invoices.show', $invoice)
            ->with(
                'error',
                sprintf(
                    'メール添付用PDFの生成に必要な情報が不足しています：%s',
                    implode('、', $missingFields)
                )
            );
    }
}
