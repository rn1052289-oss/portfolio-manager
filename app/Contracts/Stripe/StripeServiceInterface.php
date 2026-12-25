<?php

declare(strict_types=1);

namespace App\Contracts\Stripe;

use Stripe\PaymentIntent;

interface StripeServiceInterface
{
    /**
     * @param  array<string, string>  $metadata
     */
    public function createPaymentIntent(
        int $amount,
        string $currency,
        ?string $description,
        array $metadata,
        string $idempotencyKey,
    ): PaymentIntent;

    public function retrievePaymentIntent(
        string $paymentIntentId,
    ): PaymentIntent;

    /**
     * まだ支払われていないPaymentIntentを取り消す。
     */
    public function cancelPaymentIntent(
        string $paymentIntentId,
        string $idempotencyKey,
    ): PaymentIntent;
}
