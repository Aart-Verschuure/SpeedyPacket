<?php

namespace App\Http\Controllers;

use App\Http\Requests\PackageDeliveryRequest;
use App\Http\Requests\StorePackageRequest;
use App\Models\order;
use App\Models\package;
use App\Models\postcode_range;
use App\Models\price_rate;
use App\Models\status;
use App\Models\status_log;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PackageController extends Controller
{
    /**
     * Overzicht van alle zendingen van de ingelogde klant.
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $search = trim($request->string('zoek')->toString());

        $packages = $user->packages()
            ->with(['status', 'order'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('tracking_code', 'like', "%{$search}%")
                        ->orWhereHas('order', fn ($order) => $order
                            ->where('receiver_name', 'like', "%{$search}%")
                            ->orWhere('delivery_city', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (package $package) => $this->summary($package));

        return Inertia::render('packages/index', [
            'packages' => $packages,
            'search' => $search,
        ]);
    }

    /**
     * Formulier om een nieuw pakket te versturen.
     */
    public function create(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('packages/create', [
            'rates' => price_rate::query()->orderBy('price')->get(['max_weight_kg', 'max_size_cm', 'price']),
            'sender' => [
                'name' => $user->name,
                'address' => $user->street
                    ? trim("{$user->street} {$user->house_number}, {$user->postalcode} {$user->city}")
                    : null,
            ],
        ]);
    }

    /**
     * Slaat een nieuwe zending op: een bestelling, het pakket en de eerste status.
     */
    public function store(StorePackageRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $delivery = $request->deliveryData();
        $rate = $request->priceRate();
        $province = postcode_range::provinceFor($delivery['delivery_postal_code']);

        // Zou niet moeten gebeuren, want de request controleert dit al.
        abort_if($rate === null || $province === null, 422);

        $package = DB::transaction(function () use ($user, $delivery, $request, $rate, $province) {
            $firstStatus = status::initial();

            $order = order::query()->create([
                ...$delivery,
                'user_id' => $user->id,
                'order_date' => now(),
                // Betalen is nog niet gekoppeld: de bestelling geldt direct als betaald.
                'is_paid' => true,
                'status' => 'betaald',
            ]);

            $package = package::query()->create([
                'order_id' => $order->id,
                'sender_id' => $user->id,
                'status_id' => $firstStatus->id,
                'province_id' => $province->id,
                'package_number' => package::generatePackageNumber(),
                'tracking_code' => package::generateTrackingCode(),
                'weight_kg' => $request->input('weight_kg'),
                'length_cm' => $request->integer('length_cm'),
                'width_cm' => $request->integer('width_cm'),
                'height_cm' => $request->integer('height_cm'),
                'price' => $rate->price,
                'expected_delivery_date' => $delivery['desired_delivery_date'],
            ]);

            $package->statusLogs()->create([
                'status_id' => $firstStatus->id,
                'user_id' => $user->id,
                'source' => 'system',
            ]);

            return $package;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Je pakket is aangemeld. Trackingcode: '.$package->tracking_code]);

        return to_route('packages.show', $package);
    }

    /**
     * Detailpagina van een zending met de statusgeschiedenis.
     */
    public function show(Request $request, package $package): Response
    {
        Gate::authorize('view', $package);

        $package->load(['status', 'order', 'province', 'retour', 'statusLogs' => fn ($q) => $q->with('status')->latest()->latest('id')]);

        /** @var User $user */
        $user = $request->user();

        return Inertia::render('packages/show', [
            'package' => [
                ...$this->summary($package),
                'package_number' => $package->package_number,
                'weight_kg' => $package->weight_kg,
                'dimensions' => "{$package->length_cm} × {$package->width_cm} × {$package->height_cm} cm",
                'price' => $package->price,
                'province' => $package->province?->name,
                'delivered_at' => $package->delivered_at?->format('d-m-Y H:i'),
                'delivered_to' => $package->delivered_to,
                'delivered_note' => $package->delivered_note,
                'step' => $package->status->step(),
                'total_steps' => count(status::PHASES),
                'logs' => $package->statusLogs->map(fn (status_log $log) => [
                    'id' => $log->id,
                    'status' => $log->status->name,
                    'phase' => $log->status->phase,
                    'date' => $log->created_at?->format('d-m-Y H:i'),
                ]),
                'retour' => $package->retour ? [
                    'requested_at' => $package->retour->requested_at->format('d-m-Y H:i'),
                    'cost' => $package->retour->cost,
                    'is_paid' => $package->retour->is_paid,
                ] : null,
            ],
            'can' => [
                'update' => $user->can('update', $package),
                'delete' => $user->can('delete', $package),
                'requestRetour' => $user->can('requestRetour', $package),
            ],
        ]);
    }

    /**
     * Formulier om de ontvanger of bezorging van een zending te wijzigen.
     */
    public function edit(package $package): Response
    {
        Gate::authorize('update', $package);

        $package->load('order');

        return Inertia::render('packages/edit', [
            'package' => [
                'id' => $package->id,
                'tracking_code' => $package->tracking_code,
                'receiver_name' => $package->order->receiver_name,
                'delivery_street' => $package->order->delivery_street,
                'delivery_house_number' => $package->order->delivery_house_number,
                'delivery_postal_code' => $package->order->delivery_postal_code,
                'delivery_city' => $package->order->delivery_city,
                'desired_delivery_date' => $package->order->desired_delivery_date->format('Y-m-d'),
                'time_slot' => $package->order->time_slot,
            ],
        ]);
    }

    /**
     * Slaat de gewijzigde ontvanger- en bezorggegevens op.
     */
    public function update(PackageDeliveryRequest $request, package $package): RedirectResponse
    {
        Gate::authorize('update', $package);

        $delivery = $request->deliveryData();
        $province = postcode_range::provinceFor($delivery['delivery_postal_code']);

        DB::transaction(function () use ($package, $delivery, $province) {
            $package->order->update($delivery);
            $package->update([
                'province_id' => $province->id ?? $package->province_id,
                'expected_delivery_date' => $delivery['desired_delivery_date'],
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'De zending is gewijzigd.']);

        return to_route('packages.show', $package);
    }

    /**
     * Annuleert een zending. De bestelling en het pakket worden verwijderd.
     */
    public function destroy(package $package): RedirectResponse
    {
        Gate::authorize('delete', $package);

        // Het verwijderen van de bestelling verwijdert ook het pakket en de statuslogs.
        $package->order->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'De zending is geannuleerd.']);

        return to_route('packages.index');
    }

    /**
     * De gegevens die in lijsten en op de detailpagina worden getoond.
     *
     * @return array<string, mixed>
     */
    private function summary(package $package): array
    {
        return [
            'id' => $package->id,
            'tracking_code' => $package->tracking_code,
            'status' => $package->status->name,
            'status_color' => $package->status->color,
            'receiver_name' => $package->order->receiver_name,
            'address' => "{$package->order->delivery_street} {$package->order->delivery_house_number}",
            'postal_code' => $package->order->delivery_postal_code,
            'city' => $package->order->delivery_city,
            'desired_delivery_date' => $package->order->desired_delivery_date->format('d-m-Y'),
            'time_slot' => $package->order->time_slot,
            'created_at' => $package->created_at?->format('d-m-Y'),
            'is_delivered' => $package->delivered_at !== null,
        ];
    }
}
