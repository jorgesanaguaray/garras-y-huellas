<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $message = 'Tu cuenta está desactivada. Comunícate con la tienda.';
            return $request->expectsJson()
                ? response()->json(['message' => $message, 'login_url' => route('login')], 403)
                : redirect()->route('login')->withErrors(['email' => $message]);
        }
        if (config('shop.require_email_verification') && ! $request->user()?->hasVerifiedEmail()) {
            return $request->expectsJson()
                ? response()->json([
                    'message' => 'Verifica tu correo electrónico antes de continuar comprando.',
                    'redirect_url' => route('verification.notice'),
                ], 403)
                : redirect()->route('verification.notice');
        }
        return $next($request);
    }
}
