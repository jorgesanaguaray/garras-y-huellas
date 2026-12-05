<?php

namespace App\Filament\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user()?->fresh();
        abort_unless($user && $user->role === 'admin' && $user->is_active, 403, 'Acceso exclusivo para administradores habilitados.');
        return $next($request);
    }
}
