<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireChangedPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password && ! $request->is('api/auth/me', 'api/auth/logout', 'api/auth/password')) {
            return response()->json(['message' => 'Debes cambiar la contraseña temporal antes de continuar.', 'code' => 'password_change_required'], 403);
        }

        return $next($request);
    }
}
