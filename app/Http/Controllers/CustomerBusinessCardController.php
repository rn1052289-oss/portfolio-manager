<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\CustomerBusinessCardService;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CustomerBusinessCardController extends Controller
{
    public function __invoke(
        Customer $customer,
        string $side,
        CustomerBusinessCardService $businessCardService
    ): StreamedResponse {
        $this->authorize('view', $customer);

        $path = $side === 'front'
            ? $customer->business_card_front_path
            : $customer->business_card_back_path;

        abort_unless($businessCardService->exists($path), 404);

        return $businessCardService->response($path);
    }
}
