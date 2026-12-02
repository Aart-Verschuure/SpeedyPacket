<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Wordt een account gedeactiveerd terwijl de gebruiker is ingelogd, dan
 * wordt hij bij zijn volgende klik uitgelogd.
 */
class EnsureUserIsActive
{
    public const MESSAGE = 'Je account is gedeactiveerd. Neem contact op met de beheerder.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->with('status', self::MESSAGE);
        }

        return $next($request);
    }
}
