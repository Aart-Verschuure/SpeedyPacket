<?php

namespace App\Http\Controllers;

use App\Models\deviation;
use App\Models\package;
use App\Models\pickup_point;
use App\Models\status;
use App\Models\User;
use App\Services\PickupPointService;
use App\Services\TrafficService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Webapp voor de koerier (telefoon): pakketten, adressen en (op een eigen
 * pagina) het verkeer in zijn rayon. Hij kan alleen afleveren en afwijkingen
 * melden, niets bewerken.
 */
class CourierController extends Controller
{
    /**
     * Mijn rit: de pakketten die de koerier nog moet bezorgen of naar het
     * verzamelpunt moet brengen.
     */
    public function index(Request $request): Response
    {
        $packages = $this->openPackages($request->user());

        $map = fn (package $p) => [
            'id' => $p->id,
            'tracking_code' => $p->tracking_code,
            'receiver_name' => $p->order->receiver_name,
            'address' => "{$p->order->delivery_street} {$p->order->delivery_house_number}",
            'postal_code' => $p->order->delivery_postal_code,
            'city' => $p->order->delivery_city,
            'time_slot' => $p->order->time_slot,
            'province' => $p->province->name,
        ];

        return Inertia::render('courier/index', [
            'toDeliver' => $packages->filter(fn (package $p) => $p->step() === status::OUT_FOR_DELIVERY)->map($map)->values(),
            'toCollectionPoint' => $packages->filter(fn (package $p) => $p->step() === status::TO_COLLECTION_POINT)->map($map)->values(),
        ]);
    }

    /**
     * Verkeersinformatie (NDW) voor het rayon van de koerier, op een eigen pagina.
     */
    public function traffic(Request $request, TrafficService $traffic): Response
    {
        /** @var User $user */
        $user = $request->user();
        $packages = $this->openPackages($user);

        // Het rayon van de koerier: eerst de provincies van zijn distributiecentrum,
        // daarna de provincies waar zijn pakketten nog heen moeten.
        $provinces = collect($user->distributionCenter?->provinces->sortBy('name')->pluck('name'))
            ->merge($packages->map(fn (package $p) => $p->province->name))
            ->filter()
            ->unique()
            ->values();

        return Inertia::render('courier/traffic', [
            'traffic' => $provinces->map(fn (string $name) => [
                'province' => $name,
                // [min lat, max lat, min lon, max lon], zodat de kaart op het rayon kan inzoomen.
                'bounds' => TrafficService::PROVINCE_BOUNDS[$name] ?? null,
                ...$traffic->incidentsFor($name),
            ])->values(),
        ]);
    }

    /**
     * De pakketten op de ritten van de koerier die nog niet zijn afgeleverd.
     * De koerier bepaalt zelf zijn route; we sorteren op postcode als hulpmiddel.
     *
     * @return Collection<int, package>
     */
    private function openPackages(User $user): Collection
    {
        return package::query()
            ->with(['status', 'order', 'province'])
            ->whereHas('trip', fn ($q) => $q->where('courier_id', $user->id))
            ->whereNull('delivered_at')
            ->get()
            ->sortBy(fn (package $p) => $p->order->delivery_postal_code)
            ->values();
    }

    /**
     * De gegevens van één pakket, met de mogelijkheid om af te leveren.
     */
    public function show(Request $request, package $package, PickupPointService $pickupPoints): Response
    {
        Gate::authorize('viewAsCourier', $package);

        $package->load(['status', 'order.user', 'deviations']);

        return Inertia::render('courier/show', [
            'package' => [
                'id' => $package->id,
                'tracking_code' => $package->tracking_code,
                'status' => $package->status->name,
                'status_color' => $package->status->color,
                'step' => $package->step(),
                'receiver_name' => $package->order->receiver_name,
                'address' => "{$package->order->delivery_street} {$package->order->delivery_house_number}",
                'postal_code' => $package->order->delivery_postal_code,
                'city' => $package->order->delivery_city,
                'phone' => $package->order->receiver_phone ?? $package->order->user?->phone_number,
                'time_slot' => $package->order->time_slot,
                'weight_kg' => $package->weight_kg,
                'delivered_at' => $package->delivered_at?->format('d-m-Y H:i'),
                'deviations' => $package->deviations->map(fn (deviation $d) => [
                    'id' => $d->id,
                    'type' => $d->label(),
                    'date' => $d->created_at?->format('d-m-Y H:i'),
                ]),
            ],
            'canDeliver' => $package->step() === status::OUT_FOR_DELIVERY,
            'scanned' => $request->boolean('gescand'),
            'pickupPoints' => ($pickupPoints->near($package->order->delivery_postal_code, 3) ?? collect())->map(fn (pickup_point $p) => [
                'id' => $p->id,
                'label' => "{$p->name}, {$p->street} {$p->house_number}, {$p->city}",
            ]),
            'deviationTypes' => deviation::TYPES,
            'deliveredToOptions' => package::DELIVERED_TO,
        ]);
    }

    public function scanner(): Response
    {
        return Inertia::render('scan', [
            'title' => 'Pakket scannen bij aflevering',
            'description' => 'Scan de QR-code op het pakket. Werkt de QR-code niet? Typ dan de trackingcode in.',
            'action' => route('courier.scan.store'),
        ]);
    }

    /**
     * Na het scannen gaat de koerier naar het pakket om het af te leveren.
     */
    public function scan(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:500']], ['code.required' => 'Scan of typ een trackingcode.']);

        $code = package::trackingCodeFrom($request->string('code')->toString());
        $package = $code ? package::query()->where('tracking_code', $code)->first() : null;

        if ($package === null || ! $request->user()->can('viewAsCourier', $package)) {
            throw ValidationException::withMessages(['code' => 'Dit pakket staat niet op jouw rit.']);
        }

        return to_route('courier.packages.show', ['package' => $package, 'gescand' => 1]);
    }

    /**
     * Het pakket afleveren. Is de ontvanger niet thuis, dan kiest de koerier
     * zelf of het naar de buren of naar een ophaalpunt gaat.
     */
    public function deliver(Request $request, package $package): RedirectResponse
    {
        Gate::authorize('viewAsCourier', $package);

        if ($package->step() !== status::OUT_FOR_DELIVERY) {
            throw ValidationException::withMessages(['delivered_to' => 'Dit pakket kan nu niet worden afgeleverd.']);
        }

        $validated = $request->validate([
            'delivered_to' => ['required', Rule::in(array_keys(package::DELIVERED_TO))],
            'delivered_note' => ['nullable', 'string', 'max:255', 'required_unless:delivered_to,receiver'],
        ], [
            'delivered_to.required' => 'Kies waar je het pakket hebt afgeleverd.',
            'delivered_note.required_unless' => 'Vul in bij welke buren (huisnummer) of welk ophaalpunt het pakket ligt.',
        ]);

        DB::transaction(function () use ($request, $package, $validated) {
            $package->forceFill([
                'delivered_to' => $validated['delivered_to'],
                'delivered_note' => $validated['delivered_note'] ?? null,
                'delivered_at' => now(),
            ])->save();

            $package->advanceTo(status::DELIVERED, $request->user());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pakket afgeleverd.']);

        return to_route('courier.index');
    }
}
