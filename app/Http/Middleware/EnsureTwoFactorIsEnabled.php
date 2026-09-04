<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Двухэтапная авторизация обязательна, не опциональна: пока пользователь не
 * подтвердил TOTP (2fa.setup), пускаем только на саму страницу подключения
 * и на выход - остальное приложение недоступно.
 */
class EnsureTwoFactorIsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->two_factor_confirmed_at) {
            if (! $request->routeIs('two-factor.setup') && ! $request->routeIs('logout')) {
                return redirect()->route('two-factor.setup');
            }
        }

        return $next($request);
    }
}
