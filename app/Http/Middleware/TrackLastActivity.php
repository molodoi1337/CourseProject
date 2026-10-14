<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Запоминает время последней активности пользователя (не чаще раза в 5 минут).
 */
class TrackLastActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ($user->last_active_at === null || $user->last_active_at->lt(now()->subMinutes(5)))) {
            $user->timestamps = false;
            $user->forceFill(['last_active_at' => now()])->save();
            $user->timestamps = true;
        }

        return $next($request);
    }
}
