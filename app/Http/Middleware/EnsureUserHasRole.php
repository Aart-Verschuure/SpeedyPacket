<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laat alleen gebruikers met een van de opgegeven rollen door, bijvoorbeeld
 * ->middleware('role:koerier'). De systeembeheerder mag overal bij.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        abort_if($user === null || (! $user->isAdmin() && ! $user->hasRole(...$roles)), 403, 'Je hebt geen toegang tot deze pagina.');

        return $next($request);
    }
}
