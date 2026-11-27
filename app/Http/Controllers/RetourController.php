<?php

namespace App\Http\Controllers;

use App\Models\package;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RetourController extends Controller
{
    /**
     * Overzicht van bezorgde pakketten waarvoor een retour kan worden
     * aangemeld, en van retouren die al zijn aangemeld.
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $packages = $user->packages()
            ->with(['order', 'retour'])
            ->whereNotNull('delivered_at')
            ->latest('delivered_at')
            ->get()
            ->map(fn (package $package) => [
                'id' => $package->id,
                'tracking_code' => $package->tracking_code,
                'receiver_name' => $package->order->receiver_name,
                'city' => $package->order->delivery_city,
                'delivered_at' => $package->delivered_at?->format('d-m-Y'),
                'price' => $package->price,
                'retour' => $package->retour ? [
                    'requested_at' => $package->retour->requested_at->format('d-m-Y'),
                    'is_paid' => $package->retour->is_paid,
                ] : null,
            ]);

        return Inertia::render('retours/index', [
            'packages' => $packages,
        ]);
    }

    /**
     * Meldt een retour aan voor een bezorgd pakket.
     */
    public function store(Request $request, package $package): RedirectResponse
    {
        Gate::authorize('requestRetour', $package);

        $package->retour()->create([
            'requested_at' => now(),
            // Een retour kost hetzelfde als de heenzending.
            'cost' => $package->price,
            'is_paid' => false,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'De retour is aangemeld.']);

        // Terug naar de pagina waar de klant vandaan kwam (retouroverzicht of zending).
        return back();
    }
}
