<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\PasswordResetLinkResponse;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::registerView(fn () => view('auth.register'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::verifyEmailView(fn () => view('auth.verify-email'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));

        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // 名前は登録者が自由に決められるため、本人確認前のアドレスへ届くメールには載せない。
        VerifyEmail::toMailUsing(fn (User $user, string $url): MailMessage => (new MailMessage)
            ->subject('メールアドレスの確認')
            ->greeting('メールアドレスの確認をお願いします')
            ->line('下のボタンを押すと、確認が完了します。')
            ->action('メールアドレスを確認する', $url)
            ->line('このリンクの有効期限は'.config('auth.verification.expire', 60).'分です。')
            ->line('お心当たりがない場合は、このメールを破棄してください。')
            ->salutation('ClientWork Manager'));

        ResetPassword::toMailUsing(fn (User $user, string $token): MailMessage => (new MailMessage)
            ->subject('パスワード再設定のご案内')
            ->greeting('パスワード再設定のご案内')
            ->line('パスワード再設定の申し込みを受け付けました。下のボタンから新しいパスワードを設定してください。')
            ->action('パスワードを再設定する', route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->line('このリンクの有効期限は'.config('auth.passwords.users.expire').'分です。')
            ->line('お心当たりがない場合は、このメールを破棄してください。')
            ->salutation('ClientWork Manager'));

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey)->response($this->tooManyAttempts(...));
        });

        // 登録と再設定はログイン前に使えるため、同じ接続元からの繰り返しを止める。
        RateLimiter::for('auth-forms', fn (Request $request): Limit => match (true) {
            $request->routeIs('register.store') => Limit::perHour(10)
                ->by('register|'.$request->ip())
                ->response($this->tooManyAttempts(...)),
            $request->routeIs('password.email', 'password.update') => Limit::perMinute(5)
                ->by('password-reset|'.$request->ip())
                ->response($this->tooManyAttempts(...)),
            // アドレスを変えるたびに、変更先へ確認メールが届く。
            $request->routeIs('user-profile-information.update') => Limit::perHour(10)
                ->by('profile|'.$request->user()?->id)
                ->response($this->tooManyAttempts(...)),
            default => Limit::none(),
        });
    }

    /**
     * @param  array<string, int|string>  $headers
     */
    private function tooManyAttempts(Request $request, array $headers): RedirectResponse
    {
        return back()
            ->withInput($request->only('name', 'email'))
            ->withErrors(['email' => trans('auth.throttle', [
                'minutes' => (int) ceil($headers['Retry-After'] / 60),
            ])], $request->routeIs('user-profile-information.update') ? 'updateProfileInformation' : 'default');
    }
}
