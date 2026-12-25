<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Stripe\StripeServiceInterface;
use App\Services\Stripe\StripeService;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            StripeServiceInterface::class,
            StripeService::class,
        );
    }

    public function boot(): void
    {
        // 指定しないと、ログインを切られた端末に空白の401画面が出る。
        AuthenticateSession::redirectUsing(fn (): string => route('login'));
    }
}
