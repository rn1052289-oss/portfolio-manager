<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Models\Payment;
use App\Models\User;
use App\Services\Stripe\PaymentIntentSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Stripe\PaymentIntent;
use Tests\TestCase;

final class PaymentIntentSynchronizerTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('staleStatuses')]
    public function test_succeeded_payment_is_not_overwritten_by_stale_status(string $staleStatus): void
    {
        $this->freezeSecond();

        $payment = $this->payment(Payment::STATUS_SUCCEEDED, paidAt: now()->subHour());

        app(PaymentIntentSynchronizer::class)->sync(
            $payment,
            $this->paymentIntent($payment, $staleStatus),
        );

        $payment->refresh();

        $this->assertSame(Payment::STATUS_SUCCEEDED, $payment->status);
        $this->assertTrue($payment->paid_at->equalTo(now()->subHour()));
        $this->assertNull($payment->canceled_at);
    }

    public static function staleStatuses(): array
    {
        return [
            '入力待ち' => [Payment::STATUS_REQUIRES_PAYMENT_METHOD],
            '処理中' => [Payment::STATUS_PROCESSING],
            'キャンセル' => [Payment::STATUS_CANCELED],
        ];
    }

    public function test_unpaid_payment_becomes_succeeded(): void
    {
        $payment = $this->payment(Payment::STATUS_PROCESSING);

        app(PaymentIntentSynchronizer::class)->sync(
            $payment,
            $this->paymentIntent($payment, Payment::STATUS_SUCCEEDED),
        );

        $payment->refresh();

        $this->assertSame(Payment::STATUS_SUCCEEDED, $payment->status);
        $this->assertNotNull($payment->paid_at);
    }

    private function payment(string $status, mixed $paidAt = null): Payment
    {
        return User::factory()->create()->payments()->create([
            'stripe_payment_intent_id' => 'pi_'.Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'amount' => 11_000,
            'currency' => 'jpy',
            'status' => $status,
            'paid_at' => $paidAt,
        ]);
    }

    private function paymentIntent(Payment $payment, string $status): PaymentIntent
    {
        return PaymentIntent::constructFrom([
            'id' => $payment->stripe_payment_intent_id,
            'object' => 'payment_intent',
            'amount' => 11_000,
            'currency' => 'jpy',
            'status' => $status,
            'last_payment_error' => null,
        ]);
    }
}
