<?php

declare(strict_types=1);

namespace App\Services\Stripe;

use InvalidArgumentException;
use RuntimeException;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Exception\UnexpectedValueException;
use Stripe\Webhook;

final class StripeWebhookVerifier
{
    /**
     * @throws InvalidArgumentException
     * @throws RuntimeException
     * @throws SignatureVerificationException
     * @throws UnexpectedValueException
     */
    public function verify(
        string $payload,
        ?string $signature,
    ): Event {
        $webhookSecret = config(
            'services.stripe.webhook_secret'
        );

        if (
            ! is_string($webhookSecret)
            || trim($webhookSecret) === ''
        ) {
            throw new RuntimeException(
                'StripeのWebhookシークレットが設定されていません。'
            );
        }

        if ($payload === '') {
            throw new InvalidArgumentException(
                'Stripe Webhookのペイロードが空です。'
            );
        }

        if (
            ! is_string($signature)
            || trim($signature) === ''
        ) {
            throw new InvalidArgumentException(
                'Stripe-Signatureヘッダーがありません。'
            );
        }

        return Webhook::constructEvent(
            $payload,
            $signature,
            $webhookSecret,
        );
    }
}
