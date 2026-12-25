<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/dashboard';

    /**
     * Define your route model bindings, pattern filters,
     * and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            /*
             * Stripe Webhookは、通常APIとは別の制限枠にする。
             *
             * Stripeによる再送や複数イベントの集中を考慮しつつ、
             * 異常な大量アクセスを無制限には受け付けない。
             */
            if ($request->is('api/webhooks/stripe')) {
                return Limit::perMinute(300)
                    ->by('stripe-webhook:'.$request->ip());
            }

            return Limit::perMinute(60)
                ->by($request->user()?->id ?: $request->ip());
        });

        // 宛先と本文を自由に書けるため、1アカウントから大量に送れないようにする。
        RateLimiter::for('invoice-mail', function (Request $request): array {
            $tooMany = fn (): RedirectResponse => back()
                ->withInput()
                ->withErrors(['mail' => '送れるのは1時間に30通、1日に100通までです。時間をおいて再度お試しください。']);

            return [
                Limit::perHour(30)->by('hour|'.$request->user()->id)->response($tooMany),
                Limit::perDay(100)->by('day|'.$request->user()->id)->response($tooMany),
            ];
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
