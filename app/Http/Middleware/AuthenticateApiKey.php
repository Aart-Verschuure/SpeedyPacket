<?php

namespace App\Http\Middleware;

use App\Models\api_key;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Beveiliging van de facturatie-API: elke aanvraag moet een geldige
 * sleutel meesturen in de header "Authorization: Bearer <sleutel>".
 */
class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        $key = $plain ? api_key::findActive($plain) : null;

        if ($key === null) {
            return response()->json(['message' => 'Ongeldige of ontbrekende API-sleutel.'], 401);
        }

        $key->forceFill(['last_used_at' => now()])->save();

        return $next($request);
    }
}
