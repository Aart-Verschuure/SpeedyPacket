<?php

namespace App\Http\Controllers;

use App\Http\Requests\PackageDeliveryRequest;
use App\Http\Requests\PackageMeasurementsRequest;
use App\Http\Requests\StorePackageRequest;
use App\Mail\TrackingCodeMail;
use App\Models\deviation;
use App\Models\order;
use App\Models\package;
use App\Models\postcode_range;
use App\Models\price_rate;
use App\Models\role;
use App\Models\status;
use App\Models\status_log;
use App\Models\User;
use App\Support\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * De pagina's van de verzender: pakketten aanmelden, verzendlabels printen
 * en de status bekijken.
 */
class PackageController extends Controller
{
    /**
     * Overzicht van alle zendingen van de ingelogde verzender.
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $search = trim($request->string('zoek')->toString());
        $statusId = $request->integer('status') ?: null;

        // Bezorgdatum uit de kalender (jjjj-mm-dd); een ongeldige datum wordt genegeerd.
        $date = $request->string('datum')->toString();
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false ? $date : '';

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
            ->when($date !== '', fn ($query) => $query->whereHas('order', fn ($order) => $order->whereDate('desired_delivery_date', $date)))
            ->when($statusId, fn ($query) => $query->where('status_id', $statusId))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (package $package) => $this->summary($package));

        return Inertia::render('packages/index', [
            'packages' => $packages,
            'search' => $search,
            'filters' => ['datum' => $date, 'status' => $statusId],
            // Alle statussen voor de keuzelijst, in de volgorde van de fases.
            'statuses' => status::query()->get(['id', 'name', 'phase'])
                ->sortBy(fn (status $s) => $s->step())
                ->values()
                ->map(fn (status $s) => ['id' => $s->id, 'name' => $s->name]),
            // Bestellingen van ontvangers die de verzender nog moet aanmelden.
            'toRegister' => $user->packages()->whereNull('weight_kg')->count(),
        ]);
    }

    /**
     * Formulier om een nieuw pakket aan te melden.
     */
    public function create(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('packages/create', [
            'rates' => $this->rates(),
            'sender' => [
                'name' => $user->name,
                'address' => $user->addressLine(),
            ],
            // Formaat dat op de homepagina is gekozen ("Verstuur dit pakket").
            'prefill' => [
                'weight_kg' => $this->prefillNumber($request, 'gewicht'),
                'length_cm' => $this->prefillNumber($request, 'lengte'),
                'width_cm' => $this->prefillNumber($request, 'breedte'),
                'height_cm' => $this->prefillNumber($request, 'hoogte'),
            ],
        ]);
    }

    /**
     * Een positief getal uit de querystring als tekst, of een lege string.
     */
    private function prefillNumber(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_numeric($value) && $value > 0 ? (string) $value : '';
    }

    /**
     * Slaat een nieuwe zending op: een bestelling, het pakket en de eerste
     * statussen (besteld en aangemeld bij verzender).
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

        $receiverEmail = $request->filled('receiver_email') ? strtolower($request->string('receiver_email')->toString()) : null;

        // Heeft de ontvanger een account? Dan ziet hij het pakket ook bij zijn bestellingen.
        $receiver = $receiverEmail === null ? null : User::query()
            ->where('email', $receiverEmail)
            ->whereHas('role', fn ($q) => $q->where('name', role::RECEIVER))
            ->first();

        $package = DB::transaction(function () use ($user, $delivery, $request, $rate, $province, $receiver, $receiverEmail) {
            $firstStatus = status::initial();

            $order = order::query()->create([
                ...$delivery,
                'user_id' => $receiver?->id,
                'receiver_email' => $receiverEmail,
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

            $package->advanceTo(status::REGISTERED, $user, 'system');

            return $package;
        });

        TrackingCodeMail::sendFor($package);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Je pakket is aangemeld. Trackingcode: '.$package->tracking_code]);

        return to_route('packages.show', $package);
    }

    /**
     * Detailpagina van een zending met de statusgeschiedenis.
     */
    public function show(Request $request, package $package): Response
    {
        Gate::authorize('view', $package);

        $package->load(['status', 'order', 'province', 'retour', 'deviations', 'statusLogs' => fn ($q) => $q->with('status')->latest()->latest('id')]);

        /** @var User $user */
        $user = $request->user();
        $step = $package->step();

        return Inertia::render('packages/show', [
            'package' => [
                ...$this->summary($package),
                'package_number' => $package->package_number,
                'description' => $package->order->description,
                'weight_kg' => $package->weight_kg,
                'dimensions' => $package->isRegistered() ? "{$package->length_cm} × {$package->width_cm} × {$package->height_cm} cm" : null,
                'price' => $package->price,
                'province' => $package->province->name,
                'delivered_at' => $package->delivered_at?->format('d-m-Y H:i'),
                'delivered_to' => $package->delivered_to,
                'delivered_note' => $package->delivered_note,
                'step' => $step,
                'total_steps' => count(status::PHASES),
                'next_phase' => $step < status::DELIVERED ? status::PHASES[$step + 1] : null,
                'logs' => $this->logs($package),
                // De verzender ziet alleen wat er gebeurd is, niet wie het meldde of de interne notities.
                'deviations' => $package->deviations->map(fn (deviation $d) => [
                    'id' => $d->id,
                    'type' => $d->label(),
                    'date' => $d->created_at?->format('d-m-Y H:i'),
                ]),
                'retour' => $package->retour ? [
                    'requested_at' => $package->retour->requested_at->format('d-m-Y H:i'),
                    'cost' => $package->retour->cost,
                    'is_paid' => $package->retour->is_paid,
                    'stage' => $package->retour->stage(),
                ] : null,
            ],
            'can' => [
                'update' => $user->can('update', $package),
                'delete' => $user->can('delete', $package),
                'register' => $user->can('register', $package),
                'advance' => $user->can('advanceAsSender', $package),
                'printLabel' => $user->can('printLabel', $package),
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
     * Annuleert een zending. De verzender verwijdert hiermee zijn eigen gegevens.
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
     * Formulier om een bestelling van een ontvanger aan te melden: de
     * verzender vult gewicht en afmetingen in.
     */
    public function createRegistration(package $package): Response
    {
        Gate::authorize('register', $package);

        $package->load('order');

        return Inertia::render('packages/register', [
            'package' => [
                'id' => $package->id,
                'tracking_code' => $package->tracking_code,
                'receiver_name' => $package->order->receiver_name,
                'address' => $package->order->addressLine(),
                'description' => $package->order->description,
            ],
            'rates' => $this->rates(),
        ]);
    }

    /**
     * Slaat gewicht, afmetingen en prijs op en zet het pakket op "aangemeld".
     */
    public function storeRegistration(PackageMeasurementsRequest $request, package $package): RedirectResponse
    {
        Gate::authorize('register', $package);

        $rate = $request->priceRate();
        abort_if($rate === null, 422);

        DB::transaction(function () use ($request, $package, $rate) {
            $package->update([
                ...$request->measurements(),
                'price' => $rate->price,
            ]);
            $package->advanceTo(status::REGISTERED, $request->user());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Het pakket is aangemeld. Print nu het verzendlabel.']);

        return to_route('packages.show', $package);
    }

    /**
     * Zet het pakket een stap verder: inpakken, sorteren en meegeven aan de
     * koerier naar het distributiecentrum.
     */
    public function advance(Request $request, package $package): RedirectResponse
    {
        Gate::authorize('advanceAsSender', $package);

        $package->advanceTo($package->step() + 1, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Status bijgewerkt: '.$package->status->phase]);

        return to_route('packages.show', $package);
    }

    /**
     * Het verzendlabel met QR-code, om te printen en op het pakket te plakken.
     */
    public function label(package $package): View
    {
        Gate::authorize('printLabel', $package);

        $package->load(['order', 'sender', 'province']);

        return view('labels.shipping', [
            'package' => $package,
            'qr' => QrCode::svg($package->qrPayload(), 200),
        ]);
    }

    /**
     * De pakbon (PDF): stopt de verzender in het pakket. Er staat op wat erin
     * zit, van wie het komt en hoe de ontvanger kan volgen en retourneren.
     */
    public function packingSlip(package $package): HttpResponse
    {
        Gate::authorize('printLabel', $package);

        $package->load(['order', 'sender']);

        return Pdf::loadView('labels.packing-slip', [
            'package' => $package,
            // Alleen de trackingcode: daarmee kan de ontvanger zijn pakket volgen.
            'qr' => QrCode::dataUri($package->tracking_code, 160),
            'timeSlot' => order::TIME_SLOT_LABELS[$package->order->time_slot] ?? $package->order->time_slot,
            'days' => package::RETOUR_DAYS,
        ])->download("pakbon-{$package->tracking_code}.pdf");
    }

    /**
     * De tarieven, voor de prijstabel en de prijsberekening.
     *
     * @return Collection<int, price_rate>
     */
    private function rates()
    {
        return price_rate::query()->orderBy('price')->get(['max_weight_kg', 'max_size_cm', 'price']);
    }

    /**
     * De statusgeschiedenis, nieuwste eerst.
     *
     * @return array<int, array{id: int, status: string, phase: string, date: string|null}>
     */
    private function logs(package $package): array
    {
        return $package->statusLogs->map(fn (status_log $log) => [
            'id' => $log->id,
            'status' => $log->status->name,
            'phase' => $log->status->phase,
            'date' => $log->created_at?->format('d-m-Y H:i'),
        ])->values()->all();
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
            'needs_registration' => ! $package->isRegistered(),
        ];
    }
}
