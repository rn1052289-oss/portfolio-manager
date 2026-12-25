<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Stripe\StripeServiceInterface;
use App\Services\Stripe\StripeService;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\Factory;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;
use Illuminate\Validation\Rules\Password;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            StripeServiceInterface::class,
            StripeService::class,
        );

        // 照会先が止まっているときは、3秒であきらめて登録を通す。
        $this->app->extend(
            UncompromisedVerifier::class,
            fn (): NotPwnedVerifier => new NotPwnedVerifier($this->app->make(Factory::class), 3),
        );
    }

    public function boot(): void
    {
        // 流出の照会で外へ送るのは、ハッシュの先頭5文字だけ。
        Password::defaults(fn (): Password => Password::min(8)->uncompromised());

        // 指定しないと、ログインを切られた端末に空白の401画面が出る。
        AuthenticateSession::redirectUsing(fn (): string => route('login'));
    }
}
