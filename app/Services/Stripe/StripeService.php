<?php

declare(strict_types=1);

namespace App\Services\Stripe;

use App\Contracts\Stripe\StripeServiceInterface;
use App\Exceptions\StripeNotConfiguredException;
use Stripe\PaymentIntent;
use Stripe\StripeClient;

final class StripeService implements StripeServiceInterface
{
    private ?StripeClient $client = null;

    /**
     * StripeにPaymentIntentを作成する。
     *
     * @param  array<string, string>  $metadata
     */
    public function createPaymentIntent(
        int $amount,
        string $currency,
        ?string $description,
        array $metadata,
        string $idempotencyKey,
    ): PaymentIntent {
        $parameters = [
            'amount' => $amount,
            'currency' => strtolower($currency),
            'automatic_payment_methods' => [
                'enabled' => true,
                'allow_redirects' => 'never',
            ],
            'metadata' => $metadata,
        ];

        if (is_string($description) && $description !== '') {
            $parameters['description'] = $description;
        }

        return $this->client()->paymentIntents->create(
            $parameters,
            [
                'idempotency_key' => $idempotencyKey,
            ],
        );
    }

    /**
     * 作成済みのPaymentIntentをStripeから取得する。
     */
    public function retrievePaymentIntent(
        string $paymentIntentId,
    ): PaymentIntent {
        return $this->client()->paymentIntents->retrieve(
            $paymentIntentId,
            [],
        );
    }

    public function cancelPaymentIntent(
        string $paymentIntentId,
        string $idempotencyKey,
    ): PaymentIntent {
        return $this->client()->paymentIntents->cancel(
            $paymentIntentId,
            [],
            ['idempotency_key' => $idempotencyKey],
        );
    }

    /**
     * 請求書の表示だけならStripeの設定は不要なため、通信する時点で初めて生成する。
     *
     * @throws StripeNotConfiguredException
     */
    private function client(): StripeClient
    {
        if ($this->client instanceof StripeClient) {
            return $this->client;
        }

        $secret = config('services.stripe.secret');

        if (! is_string($secret) || $secret === '') {
            throw new StripeNotConfiguredException;
        }

        return $this->client = new StripeClient($secret);
    }
}
