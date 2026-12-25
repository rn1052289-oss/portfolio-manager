<?php

declare(strict_types=1);

namespace Tests\Fakes\Stripe;

use App\Contracts\Stripe\StripeServiceInterface;
use Closure;
use LogicException;
use Stripe\PaymentIntent;

final class FakeStripeService implements StripeServiceInterface
{
    private ?PaymentIntent $paymentIntentToReturn = null;

    /**
     * @var array<int, array{
     *     amount: int,
     *     currency: string,
     *     description: string|null,
     *     metadata: array<string, string>,
     *     idempotency_key: string
     * }>
     */
    private array $createPaymentIntentCalls = [];

    /**
     * @var array<int, string>
     */
    private array $retrievePaymentIntentIds = [];

    /** @var array<int, string> */
    private array $canceledPaymentIntentIds = [];

    private ?Closure $duringRequest = null;

    public function duringRequest(Closure $callback): self
    {
        $this->duringRequest = $callback;

        return $this;
    }

    public function returnPaymentIntent(
        PaymentIntent $paymentIntent,
    ): self {
        $this->paymentIntentToReturn = $paymentIntent;

        return $this;
    }

    /**
     * @return array<int, array{
     *     amount: int,
     *     currency: string,
     *     description: string|null,
     *     metadata: array<string, string>,
     *     idempotency_key: string
     * }>
     */
    public function createPaymentIntentCalls(): array
    {
        return $this->createPaymentIntentCalls;
    }

    /**
     * @return array<int, string>
     */
    public function retrievePaymentIntentIds(): array
    {
        return $this->retrievePaymentIntentIds;
    }

    /**
     * @param  array<string, string>  $metadata
     */
    public function createPaymentIntent(
        int $amount,
        string $currency,
        ?string $description,
        array $metadata,
        string $idempotencyKey,
    ): PaymentIntent {
        $this->createPaymentIntentCalls[] = [
            'amount' => $amount,
            'currency' => $currency,
            'description' => $description,
            'metadata' => $metadata,
            'idempotency_key' => $idempotencyKey,
        ];

        return $this->paymentIntent();
    }

    public function retrievePaymentIntent(
        string $paymentIntentId,
    ): PaymentIntent {
        $this->retrievePaymentIntentIds[] = $paymentIntentId;

        $paymentIntent = $this->paymentIntent();

        if ($paymentIntent->id !== $paymentIntentId) {
            throw new LogicException(
                '取得対象のPaymentIntent IDが一致しません。'
            );
        }

        return $paymentIntent;
    }

    public function cancelPaymentIntent(
        string $paymentIntentId,
        string $idempotencyKey,
    ): PaymentIntent {
        $this->canceledPaymentIntentIds[] = $paymentIntentId;

        return PaymentIntent::constructFrom([
            ...$this->paymentIntent()->toArray(),
            'status' => 'canceled',
        ]);
    }

    /**
     * @return array<int, string>
     */
    public function canceledPaymentIntentIds(): array
    {
        return $this->canceledPaymentIntentIds;
    }

    private function paymentIntent(): PaymentIntent
    {
        if ($this->duringRequest !== null) {
            $callback = $this->duringRequest;
            $this->duringRequest = null;
            $callback();
        }

        if (! $this->paymentIntentToReturn instanceof PaymentIntent) {
            throw new LogicException(
                'FakeStripeServiceへ返却するPaymentIntentが設定されていません。'
            );
        }

        return $this->paymentIntentToReturn;
    }
}
