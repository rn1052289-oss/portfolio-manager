<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Stripe\StripeServiceInterface;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Stripe\PaymentIntent;
use Tests\Fakes\Stripe\FakeStripeService;
use Tests\TestCase;

final class InvoiceStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_record_bank_transfer(): void
    {
        $this->travelTo('2026-08-10 12:00:00');
        $invoice = Invoice::factory()->overdue()->create();

        $this->actingAs($invoice->user)
            ->get(route('invoices.show', $invoice))
            ->assertSee('入金済みにする')
            ->assertSee('この請求書をキャンセル');

        $this->patch(route('invoices.mark-as-paid', $invoice), ['paid_on' => '2026-08-07'])
            ->assertRedirect(route('invoices.show', $invoice))
            ->assertSessionHas('success');

        $invoice->refresh();
        $this->assertTrue($invoice->isPaid());
        $this->assertSame('2026-08-07', $invoice->paid_at->toDateString());

        $this->get(route('invoices.show', $invoice))
            ->assertSee('2026年8月7日')
            ->assertDontSee('入金済みにする');
    }

    #[DataProvider('invalidDates')]
    public function test_invalid_payment_date_is_rejected(?string $paidOn): void
    {
        $this->travelTo('2026-08-10 12:00:00');
        $invoice = Invoice::factory()->sent()->create();

        $this->actingAs($invoice->user)
            ->patch(route('invoices.mark-as-paid', $invoice), ['paid_on' => $paidOn])
            ->assertSessionHasErrors('paid_on');

        $this->assertTrue($invoice->refresh()->isSent());
    }

    public static function invalidDates(): array
    {
        return [
            '未入力' => [null],
            '未来の日付' => ['2026-08-11'],
            '日付ではない値' => ['abc'],
        ];
    }

    public function test_owner_can_cancel_sent_invoice(): void
    {
        $invoice = Invoice::factory()->sent()->create();

        $this->actingAs($invoice->user)
            ->patch(route('invoices.cancel', $invoice))
            ->assertSessionHas('success');

        $this->assertTrue($invoice->refresh()->isCanceled());
        $this->assertNotNull($invoice->canceled_at);
    }

    public function test_other_users_and_closed_invoices_are_forbidden(): void
    {
        $sent = Invoice::factory()->sent()->create();
        $paid = Invoice::factory()->paid()->create();

        $this->actingAs(User::factory()->create());
        $this->patch(route('invoices.mark-as-paid', $sent), ['paid_on' => today()->toDateString()])->assertForbidden();
        $this->patch(route('invoices.cancel', $sent))->assertForbidden();

        $this->actingAs($paid->user);
        $this->patch(route('invoices.mark-as-paid', $paid), ['paid_on' => today()->toDateString()])->assertForbidden();
        $this->patch(route('invoices.cancel', $paid))->assertForbidden();

        $this->assertTrue($sent->refresh()->isSent());
        $this->assertTrue($paid->refresh()->isPaid());
    }

    public function test_open_online_payment_is_canceled_before_recording_transfer(): void
    {
        $invoice = Invoice::factory()->sent()->create();
        $payment = $this->payment($invoice, Payment::STATUS_REQUIRES_PAYMENT_METHOD);
        $fake = $this->fakeStripe($payment, Payment::STATUS_REQUIRES_PAYMENT_METHOD);

        $this->actingAs($invoice->user)
            ->patch(route('invoices.mark-as-paid', $invoice), ['paid_on' => today()->toDateString()])
            ->assertSessionHas('success');

        $this->assertSame([$payment->stripe_payment_intent_id], $fake->canceledPaymentIntentIds());
        $this->assertTrue($payment->refresh()->isCanceled());
        $this->assertTrue($invoice->refresh()->isPaid());
    }

    #[DataProvider('statusesThatCannotBeStopped')]
    public function test_invoice_is_unchanged_when_online_payment_has_progressed(string $stripeStatus): void
    {
        $invoice = Invoice::factory()->sent()->create();
        $payment = $this->payment($invoice, Payment::STATUS_REQUIRES_PAYMENT_METHOD);
        $fake = $this->fakeStripe($payment, $stripeStatus);

        $this->actingAs($invoice->user)
            ->patch(route('invoices.cancel', $invoice))
            ->assertSessionHas('error');

        $this->assertSame([], $fake->canceledPaymentIntentIds());
        $this->assertTrue($invoice->refresh()->isSent());
    }

    public static function statusesThatCannotBeStopped(): array
    {
        return [
            '処理中' => [Payment::STATUS_PROCESSING],
            '成功' => [Payment::STATUS_SUCCEEDED],
        ];
    }

    public function test_payment_started_during_cancellation_stops_the_change(): void
    {
        $invoice = Invoice::factory()->sent()->create();
        $payment = $this->payment($invoice, Payment::STATUS_REQUIRES_PAYMENT_METHOD);

        $this->fakeStripe($payment, Payment::STATUS_REQUIRES_PAYMENT_METHOD)
            ->duringRequest(fn () => $this->payment($invoice, Payment::STATUS_REQUIRES_PAYMENT_METHOD));

        $this->actingAs($invoice->user)
            ->patch(route('invoices.cancel', $invoice))
            ->assertSessionHas('error');

        $this->assertTrue($invoice->refresh()->isSent());
    }

    private function payment(Invoice $invoice, string $status): Payment
    {
        $payment = new Payment([
            'project_id' => $invoice->project_id,
            'stripe_payment_intent_id' => 'pi_'.Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'amount' => $invoice->total_amount,
            'currency' => 'jpy',
            'status' => $status,
        ]);

        $payment->user_id = $invoice->user_id;
        $invoice->payments()->save($payment);

        return $payment;
    }

    private function fakeStripe(Payment $payment, string $status): FakeStripeService
    {
        $fake = (new FakeStripeService)->returnPaymentIntent(PaymentIntent::constructFrom([
            'id' => $payment->stripe_payment_intent_id,
            'object' => 'payment_intent',
            'amount' => $payment->amount,
            'currency' => 'jpy',
            'status' => $status,
            'last_payment_error' => null,
        ]));

        $this->app->instance(StripeServiceInterface::class, $fake);

        return $fake;
    }
}
