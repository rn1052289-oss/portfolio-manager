<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\MissingInvoicePdfFieldsException;
use App\Models\Invoice;
use App\Services\InvoicePdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

final class InvoicePdfController extends Controller
{
    public function preview(
        Invoice $invoice,
        InvoicePdfService $invoicePdfService
    ): Response|RedirectResponse {
        /*
         * 所有者本人だけがPDFを表示できます。
         *
         * PDFには住所・金額・振込先などが含まれるため、
         * ファイル生成前に必ず認可します。
         */
        $this->authorize('view', $invoice);

        $missingFields = $invoicePdfService
            ->missingRequiredFields($invoice);

        if ($missingFields !== []) {
            return $this->redirectWithMissingFields(
                $invoice,
                $missingFields
            );
        }

        return $invoicePdfService
            ->make($invoice)
            ->stream(
                $invoicePdfService->downloadFileName($invoice)
            );
    }

    public function download(
        Invoice $invoice,
        InvoicePdfService $invoicePdfService
    ): Response|RedirectResponse {
        $this->authorize('view', $invoice);

        $missingFields = $invoicePdfService
            ->missingRequiredFields($invoice);

        if ($missingFields !== []) {
            return $this->redirectWithMissingFields(
                $invoice,
                $missingFields
            );
        }

        return $invoicePdfService
            ->make($invoice)
            ->download(
                $invoicePdfService->downloadFileName($invoice)
            );
    }

    /**
     * @param  array<int, string>  $missingFields
     */
    private function redirectWithMissingFields(
        Invoice $invoice,
        array $missingFields
    ): RedirectResponse {
        return redirect()
            ->route('invoices.show', $invoice)
            ->with('error', (new MissingInvoicePdfFieldsException($missingFields))->getMessage());
    }
}
