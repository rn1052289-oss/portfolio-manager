<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskDueReminderNotification;
use App\Services\TaskDueNotificationService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_verifies_the_address_from_the_mailed_link(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => '山田 太郎',
            'email' => 'user@example.com',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect('/dashboard');

        $user = User::query()->sole();
        $this->assertFalse($user->hasVerifiedEmail());

        $url = null;
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user, &$url): bool {
            $url = $notification->toMail($user)->actionUrl;

            return true;
        });

        $this->get($url)->assertRedirect('/dashboard?verified=1');
        $this->assertTrue($user->refresh()->hasVerifiedEmail());
    }

    public function test_unverified_user_cannot_send_invoices(): void
    {
        Mail::fake();
        $user = User::factory()->unverified()->create();
        $invoice = Invoice::factory()->for($user)->create();

        $this->actingAs($user)
            ->get(route('invoices.mail.create', $invoice))
            ->assertRedirect(route('verification.notice'));

        $this->post(route('invoices.mail.store', $invoice), [
            'recipient_email' => 'customer@example.com',
            'subject' => '件名',
            'message_body' => '本文',
        ])->assertRedirect(route('verification.notice'));

        Mail::assertNothingOutgoing();

        $this->get(route('verification.notice'))->assertOk()->assertSee($user->email);
        $this->get(route('profile.show'))->assertOk()->assertSee(route('verification.notice'));
    }

    public function test_changing_the_address_requires_verification_again(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('user-profile-information.update'), [
            'name' => $user->name,
            'email' => 'changed@example.com',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($user->refresh()->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_repeated_address_changes_are_limited(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach (range(1, 11) as $number) {
            $response = $this->put(route('user-profile-information.update'), [
                'name' => $user->name,
                'email' => "changed{$number}@example.com",
            ]);
        }

        $response->assertSessionHasErrors(['email'], null, 'updateProfileInformation');
        Notification::assertSentToTimes($user, VerifyEmail::class, 10);
    }

    public function test_due_reminders_are_not_sent_to_unverified_addresses(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $project = Project::factory()->for($user)->create();
        Task::factory()->forProject($project)->notStarted()->dueOn('2030-01-10')->create();

        $service = app(TaskDueNotificationService::class);

        $this->assertSame(0, $service->sendEligibleNotifications('2030-01-10')['sent_email_count']);
        Notification::assertNothingSent();

        $user->markEmailAsVerified();

        $this->assertSame(1, $service->sendEligibleNotifications('2030-01-10')['sent_email_count']);
        Notification::assertSentTo($user, TaskDueReminderNotification::class);
    }

    public function test_account_mails_do_not_carry_the_name_chosen_by_the_registrant(): void
    {
        $user = User::factory()->create(['name' => '[当選しました](https://example.com/spam)']);

        foreach ([new VerifyEmail, new ResetPassword('token')] as $notification) {
            $this->assertStringNotContainsString('当選しました', (string) $notification->toMail($user)->render());
        }
    }
}
