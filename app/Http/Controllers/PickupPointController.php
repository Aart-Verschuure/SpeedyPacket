<?php

namespace App\Http\Controllers;

use App\Models\pickup_point;
use App\Services\PickupPointService;
use App\Support\Postcode;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PickupPointController extends Controller
{
    /**
     * Zoek ophaalpunten in de buurt van een postcode.
     */
    public function index(Request $request, PickupPointService $service): Response
    {
        $postcode = trim($request->string('postcode')->toString());
        $points = null;
        $unavailable = false;

        if ($postcode !== '') {
            $request->validate(
                ['postcode' => ['required', 'string', 'regex:'.Postcode::REGEX]],
                ['postcode.regex' => 'Vul een geldige postcode in, bijvoorbeeld 1234 AB.'],
            );

            $found = $service->near($postcode);
            $unavailable = $found === null;

            $points = $found?->map(fn (pickup_point $point) => [
                'id' => $point->id,
                'name' => $point->name,
                'address' => "{$point->street} {$point->house_number}",
                'postal_code' => $point->postal_code,
                'city' => $point->city,
                'province' => $point->province?->name,
                'opening_hours' => $point->opening_hours,
            ]);
        }

        return Inertia::render('pickup-points/index', [
            'postcode' => $postcode,
            'points' => $points,
            'unavailable' => $unavailable,
        ]);
    }
}
