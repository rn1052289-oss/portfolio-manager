<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Invoice\CloseInvoiceAction;
use App\Exceptions\InvoicePaymentInProgressException;
use App\Exceptions\StripeNotConfiguredException;
use App\Http\Requests\MarkInvoiceAsPaidRequest;
use App\Models\Invoice;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Stripe\Exception\ApiErrorException;

final class InvoiceStatusController extends Controller
{
    public function markAsPaid(
        MarkInvoiceAsPaidRequest $request,
        Invoice $invoice,
        CloseInvoiceAction $action,
    ): RedirectResponse {
        $this->authorize('markAsPaid', $invoice);

        $paidAt = Carbon::createFromFormat('!Y-m-d', $request->validated('paid_on'));

        return $this->respond(
            $invoice,
            fn () => $action->markAsPaid($invoice, $paidAt),
            '入金を記録しました。',
        );
    }

    public function cancel(Invoice $invoice, CloseInvoiceAction $action): RedirectResponse
    {
        $this->authorize('cancel', $invoice);

        return $this->respond(
            $invoice,
            fn () => $action->cancel($invoice),
            '請求書をキャンセルしました。',
        );
    }

    private function respond(Invoice $invoice, Closure $operation, string $message): RedirectResponse
    {
        $redirect = redirect()->route('invoices.show', $invoice);

        try {
            $operation();
        } catch (InvoicePaymentInProgressException $exception) {
            return $redirect->with('error', $exception->getMessage());
        } catch (ApiErrorException|StripeNotConfiguredException $exception) {
            report($exception);

            return $redirect->with(
                'error',
                '開始済みのオンライン決済を取り消せなかったため、請求書は変更していません。時間をおいてお試しください。',
            );
        }

        return $redirect->with('success', $message);
    }
}
