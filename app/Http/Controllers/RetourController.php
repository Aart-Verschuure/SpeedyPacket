<?php

namespace App\Http\Controllers;

use App\Models\distribution_center;
use App\Models\package;
use App\Models\User;
use App\Support\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Retourneren: binnen 30 dagen na bezorging. De ontvanger betaalt de
 * retourkosten, brengt het pakket naar het distributiecentrum en daarna
 * gaat het terug naar de verzender.
 */
class RetourController extends Controller
{
    /**
     * Bezorgde pakketten van de ontvanger, met of zonder retour.
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $packages = package::query()
            ->with(['order', 'sender', 'retour'])
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id))
            ->whereNotNull('delivered_at')
            ->latest('delivered_at')
            ->get()
            ->map(fn (package $package) => [
                'id' => $package->id,
                'tracking_code' => $package->tracking_code,
                'description' => $package->order->description,
                'sender' => $package->sender->name,
                'delivered_at' => $package->delivered_at?->format('d-m-Y'),
                'retour_deadline' => $package->delivered_at?->addDays(package::RETOUR_DAYS)->format('d-m-Y'),
                'price' => $package->price,
                'can_request' => $package->canRequestRetour(),
                'retour' => $package->retour ? [
                    'requested_at' => $package->retour->requested_at->format('d-m-Y'),
                    'cost' => $package->retour->cost,
                    'is_paid' => $package->retour->is_paid,
                    'stage' => $package->retour->stage(),
                ] : null,
            ]);

        return Inertia::render('retours/index', [
            'packages' => $packages,
            'retourDays' => package::RETOUR_DAYS,
        ]);
    }

    /**
     * Meldt een retour aan. De retourkosten zijn gelijk aan de verzendkosten.
     */
    public function store(package $package): RedirectResponse
    {
        Gate::authorize('requestRetour', $package);

        $package->retour()->create([
            'requested_at' => now(),
            'cost' => $package->price ?? 0,
            'is_paid' => false,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'De retour is aangemeld. Betaal de retourkosten en print de retourbon.']);

        return back();
    }

    /**
     * De ontvanger betaalt de retourkosten. Er is nog geen betaalprovider
     * gekoppeld, dus de betaling wordt direct als gelukt vastgelegd.
     */
    public function pay(package $package): RedirectResponse
    {
        Gate::authorize('viewAsReceiver', $package);

        abort_if($package->retour === null, 404);

        $package->retour->update(['is_paid' => true]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'De retourkosten zijn betaald.']);

        return back();
    }

    /**
     * De retourbon als PDF. Er zit er een in elk pakket, maar de ontvanger
     * kan hem ook zelf printen.
     */
    public function slip(package $package): HttpResponse
    {
        Gate::authorize('printRetourSlip', $package);

        $package->load(['order', 'sender', 'retour']);

        $returnCode = 'RT-'.$package->tracking_code;

        return Pdf::loadView('labels.retour-slip', [
            'package' => $package,
            'returnCode' => $returnCode,
            'qr' => QrCode::dataUri("SpeedyPacket retour\n{$returnCode}\nTrack: {$package->tracking_code}", 160),
            'center' => distribution_center::query()->where('province_id', $package->province_id)->first(),
            'days' => package::RETOUR_DAYS,
        ])->download("retourbon-{$package->tracking_code}.pdf");
    }
}
