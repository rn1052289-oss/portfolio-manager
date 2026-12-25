<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\Csv\CustomerCsvExport;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerCsvExportController extends Controller
{
    public function __invoke(
        Request $request,
        CustomerCsvExport $csvExport
    ): StreamedResponse {
        $this->authorize(
            'viewAny',
            Customer::class
        );

        return $csvExport->download(
            $request->user()
        );
    }
}
