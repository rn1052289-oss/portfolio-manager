<?php

declare(strict_types=1);

namespace App\Actions\Invoice;

use App\Exceptions\InvoiceAlreadySendingException;
use App\Exceptions\MissingInvoicePdfFieldsException;
use App\Mail\InvoiceMail;
use App\Models\Invoice;
use App\Services\InvoicePdfService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * PDFを作成して請求書をメールで送る。
 *
 * 送信済みへの変更を先に確定させるのは、メールの支払いリンクを確実に有効にするため。
 * 先に送ると、その後の保存に失敗したとき、顧客に届いたリンクだけが404になる。
 */
final class SendInvoiceAction
{
    private const LOCK_SECONDS = 180;

    public function __construct(
        private readonly InvoicePdfService $pdfService,
    ) {}

    /**
     * @param  array{recipient_email: string, subject: string, body: string}  $message
     * @return bool 初回の送信ならtrue
     *
     * @throws InvoiceAlreadySendingException
     * @throws MissingInvoicePdfFieldsException
     */
    public function execute(Invoice $invoice, array $message): bool
    {
        // 送信中はDBロックを持たないため、ボタンの連打による二重送信はここで防ぐ。
        $lock = Cache::lock("invoice-mail:{$invoice->getKey()}", self::LOCK_SECONDS);

        if (! $lock->get()) {
            throw new InvoiceAlreadySendingException;
        }

        try {
            return $this->send($invoice, $message);
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  array{recipient_email: string, subject: string, body: string}  $message
     */
    private function send(Invoice $invoice, array $message): bool
    {
        [$invoice, $isFirstSend] = $this->publish($invoice);

        try {
            $pdfPath = $this->pdfService->store($invoice);

            Mail::to($message['recipient_email'])->send(new InvoiceMail(
                invoice: $invoice,
                mailSubject: $message['subject'],
                messageBody: $message['body'],
                pdfPath: $pdfPath,
                pdfFileName: $this->pdfService->downloadFileName($invoice),
                paymentUrl: route('invoice-payments.show', ['publicToken' => $invoice->public_token]),
            ));
        } catch (Throwable $exception) {
            if ($isFirstSend) {
                $this->revertToDraft($invoice);
            }

            throw $exception;
        }

        // 送信中に入金やキャンセルがあっても、statusには触れず送信記録だけを残す。
        Invoice::query()->whereKey($invoice->getKey())->update([
            'sent_at' => now(),
            'last_sent_to' => $message['recipient_email'],
            'send_count' => DB::raw('send_count + 1'),
            'pdf_path' => $pdfPath,
        ]);

        return $isFirstSend;
    }

    /**
     * 下書きを送信済みにして、公開ページを開ける状態にする。
     *
     * @return array{Invoice, bool}
     */
    private function publish(Invoice $invoice): array
    {
        return DB::transaction(function () use ($invoice): array {
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            Gate::authorize('send', $locked);

            $missingFields = $this->pdfService->missingRequiredFields($locked);

            if ($missingFields !== []) {
                throw new MissingInvoicePdfFieldsException($missingFields);
            }

            $isFirstSend = $locked->isDraft();

            if ($isFirstSend) {
                $locked->fill(['status' => Invoice::STATUS_SENT])->save();
            }

            return [$locked, $isFirstSend];
        });
    }

    private function revertToDraft(Invoice $invoice): void
    {
        Invoice::query()
            ->whereKey($invoice->getKey())
            ->where('status', Invoice::STATUS_SENT)
            ->where('send_count', 0)
            ->whereDoesntHave('payments')
            ->update(['status' => Invoice::STATUS_DRAFT]);
    }
}
