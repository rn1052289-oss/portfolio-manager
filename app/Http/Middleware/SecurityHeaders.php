<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // ほかのサイトに画面を埋め込み、気づかないうちに操作させる攻撃を防ぐ。
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'");
        $response->headers->set('X-Frame-Options', 'DENY');

        // アップロードされたファイルを、画像以外のものとして実行させない。
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // 請求書の公開URLやパスワード再設定のURLを、外部のサイトへ伝えない。
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
