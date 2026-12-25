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
     * PaymentIntent作成時に渡された引数です。
     *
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
     * PaymentIntent取得時に指定されたStripe IDです。
     *
     * @var array<int, string>
     */
    private array $retrievePaymentIntentIds = [];

    /** @var array<int, string> */
    private array $canceledPaymentIntentIds = [];

    private ?Closure $duringRequest = null;

    /**
     * Stripeとの通信中に起きた出来事を再現します。
     */
    public function duringRequest(Closure $callback): self
    {
        $this->duringRequest = $callback;

        return $this;
    }

    /**
     * Fakeが返すPaymentIntentを設定します。
     */
    public function returnPaymentIntent(
        PaymentIntent $paymentIntent,
    ): self {
        $this->paymentIntentToReturn = $paymentIntent;

        return $this;
    }

    /**
     * PaymentIntent作成時の呼び出し履歴を返します。
     *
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
     * PaymentIntent取得時に指定されたStripe IDを返します。
     *
     * @return array<int, string>
     */
    public function retrievePaymentIntentIds(): array
    {
        return $this->retrievePaymentIntentIds;
    }

    /**
     * PaymentIntent作成時に、事前設定したFakeの結果を返します。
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
        $this->createPaymentIntentCalls[] = [
            'amount' => $amount,
            'currency' => $currency,
            'description' => $description,
            'metadata' => $metadata,
            'idempotency_key' => $idempotencyKey,
        ];

        return $this->paymentIntent();
    }

    /**
     * PaymentIntent取得時に、事前設定したFakeの結果を返します。
     */
    public function retrievePaymentIntent(
        string $paymentIntentId,
    ): PaymentIntent {
        $this->retrievePaymentIntentIds[] = $paymentIntentId;

        $paymentIntent = $this->paymentIntent();

        /*
         * Laravel側に保存されたStripe IDと、
         * Fakeへ設定したPaymentIntentのIDが一致するか確認します。
         */
        if ($paymentIntent->id !== $paymentIntentId) {
            throw new LogicException(
                '取得対象のPaymentIntent IDが一致しません。'
            );
        }

        return $paymentIntent;
    }

    /**
     * 取り消しに成功した状態のPaymentIntentを返します。
     */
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

    /**
     * 設定済みのPaymentIntentを取得します。
     */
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
