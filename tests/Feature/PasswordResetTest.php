<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_links_to_password_reset(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('password.request'));

        $this->get(route('password.request'))->assertOk();
    }

    public function test_user_can_reset_password_from_the_mailed_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status', '入力したメールアドレスが登録されている場合は、再設定用のメールを送りました。');

        $url = null;

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user, &$url): bool {
            $mail = $notification->toMail($user);
            $url = $mail->actionUrl;

            return $mail->subject === 'パスワード再設定のご案内';
        });

        $this->get($url)->assertOk()->assertSee($user->email);

        $this->post(route('password.update'), [
            'token' => basename(parse_url($url, PHP_URL_PATH)),
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-password-123', $user->refresh()->password));
    }

    public function test_invalid_token_does_not_change_password(): void
    {
        $user = User::factory()->create();
        $before = $user->password;

        $this->post(route('password.update'), [
            'token' => 'invalid',
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors('email');

        $this->assertSame($before, $user->refresh()->password);
    }

    public function test_reset_request_does_not_reveal_whether_the_account_exists(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $responses = collect([
            $user->email,
            // 同じアドレスへ続けて送れない場合も、登録済みだと分かる手がかりになる。
            $user->email,
            'nobody@example.com',
        ])->map(fn (string $email) => $this
            ->from(route('password.request'))
            ->post(route('password.email'), ['email' => $email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasNoErrors()
            ->getSession()
            ->get('status'));

        $this->assertCount(1, $responses->unique());
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_reset_form_does_not_reveal_whether_the_account_exists(): void
    {
        $messages = collect([User::factory()->create()->email, 'nobody@example.com'])
            ->map(fn (string $email) => $this->post(route('password.update'), [
                'token' => 'invalid',
                'email' => $email,
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])->getSession()->get('errors')->first('email'));

        $this->assertCount(1, $messages->unique());
    }

    public function test_repeated_reset_requests_are_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('password.email'), ['email' => "nobody{$attempt}@example.com"])
                ->assertSessionHasNoErrors();
        }

        $this->post(route('password.email'), ['email' => 'nobody6@example.com'])
            ->assertSessionHasErrors('email');

        // 画面を開くだけなら制限しない。
        $this->get(route('password.request'))->assertOk();
    }

    public function test_confirm_password_page_is_available(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('password.confirm'))
            ->assertOk();
    }
}
