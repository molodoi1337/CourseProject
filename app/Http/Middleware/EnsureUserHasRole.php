<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Пропускает запрос, только если роль пользователя входит в список разрешённых.
 * Использование в маршрутах: ->middleware('role:admin')
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null || ! in_array($user->role->code, $roles, true)) {
            abort(403, 'Недостаточно прав для доступа к этой странице.');
        }

        return $next($request);
    }
}
