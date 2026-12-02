<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\RoleTwoFactor;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use Symfony\Component\HttpFoundation\Response;

/**
 * 2FA is verplicht (PvE). Zonder 2FA word je naar de beveiligingsinstellingen
 * gestuurd tot je het hebt ingesteld.
 */
class EnsureTwoFactorIsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user !== null && Features::enabled(Features::twoFactorAuthentication()) && ! $user->hasTwoFactorEnabled()
            && ! RoleTwoFactor::adoptFor($user)) {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => 'Stel eerst tweestapsverificatie in. Dat is verplicht voor alle gebruikers.',
            ]);

            return to_route('security.edit');
        }

        return $next($request);
    }
}
