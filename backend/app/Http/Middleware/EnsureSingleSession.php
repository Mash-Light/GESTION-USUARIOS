<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSingleSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $sessionHash = hash('sha256', $request->session()->getId());

        if (! $user || $user->locked_at || ! hash_equals((string) $user->active_session_hash, $sessionHash)) {
            Auth::guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json(['message' => 'La sesión ya no es válida. Inicia sesión nuevamente.'], 401);
        }

        return $next($request);
    }
}
