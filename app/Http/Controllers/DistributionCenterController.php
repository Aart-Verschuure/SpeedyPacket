<?php

namespace App\Http\Controllers;

use App\Models\deviation;
use App\Models\distribution_center;
use App\Models\package;
use App\Models\province;
use App\Models\role;
use App\Models\status;
use App\Models\status_log;
use App\Models\storage_location;
use App\Models\task;
use App\Models\trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * De centrale applicatie van het distributiecentrum. Zoveel mogelijk gaat
 * automatisch: bij het scannen krijgt een pakket zelf de juiste status en
 * opslaglocatie. Wat de medewerker zelf doet, is één knop per stap.
 */
class DistributionCenterController extends Controller
{
    /**
     * Stappen die een medewerker met één knop doorzet: huidige stap => volgende stap.
     * Binnenkomst (scannen) en uitschrijven aan een koerier gaan apart.
     */
    private const MANUAL_STEPS = [
        status::ARRIVED_AT_DISTRIBUTION_CENTER => status::REGISTERED_AT_DISTRIBUTION_CENTER,
        status::REGISTERED_AT_DISTRIBUTION_CENTER => status::SORTING_AT_DISTRIBUTION_CENTER,
        status::SORTING_AT_DISTRIBUTION_CENTER => status::READY_AT_DISTRIBUTION_CENTER,
        status::ARRIVED_AT_COLLECTION_POINT => status::SORTING_AT_COLLECTION_POINT,
        status::SORTING_AT_COLLECTION_POINT => status::READY_AT_COLLECTION_POINT,
    ];

    /**
     * Na deze stappen gaat het pakket mee met een koerier (uitschrijven).
     */
    private const CHECKOUT_STEPS = [
        status::READY_AT_DISTRIBUTION_CENTER => status::TO_COLLECTION_POINT,
        status::READY_AT_COLLECTION_POINT => status::OUT_FOR_DELIVERY,
    ];

    /**
     * Stuurt door naar de pagina van het eigen distributiecentrum. Een
     * coördinator zonder eigen centrum komt bij het eerste centrum uit.
     */
    public function index(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $center = $user->distributionCenter
            ?? ($user->seesAllDistributionCenters() ? distribution_center::query()->orderBy('name')->first() : null);

        abort_if($center === null, 403, 'Je bent nog niet aan een distributiecentrum gekoppeld. Vraag de beheerder om dit in te stellen.');

        return to_route('dc.centers.show', $center);
    }

    /**
     * De pagina van één distributiecentrum met de pakketten die erbij horen.
     * De coördinator kan met een keuzelijst naar een ander centrum wisselen;
     * een magazijnmedewerker ziet alleen zijn eigen centrum.
     */
    public function center(Request $request, distribution_center $center): Response
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $user->seesAllDistributionCenters() || $user->distribution_center_id === $center->id,
            403,
            'Je kunt alleen de pakketten van je eigen distributiecentrum bekijken.',
        );

        $search = trim($request->string('zoek')->toString());
        $provinceId = $request->integer('provincie') ?: null;
        $scope = $request->string('filter')->toString() ?: 'in-dc';

        $query = package::query()
            ->inDistributionCenter($center)
            ->with(['status', 'order', 'province', 'storageLocation.province'])
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('tracking_code', 'like', "%{$search}%")
                    ->orWhere('package_number', 'like', "%{$search}%")
                    ->orWhereHas('order', fn ($o) => $o->where('receiver_name', 'like', "%{$search}%"));
            }))
            ->when($provinceId, fn ($q) => $q->where('province_id', $provinceId));

        $steps = match ($scope) {
            'onderweg' => [status::REGISTERED, status::TO_DISTRIBUTION_CENTER],
            'koerier' => [status::TO_COLLECTION_POINT, status::OUT_FOR_DELIVERY],
            'alle' => null,
            default => [status::ARRIVED_AT_DISTRIBUTION_CENTER, status::READY_AT_COLLECTION_POINT],
        };

        if ($steps !== null) {
            $query->whereHas('status', fn ($q) => $q->whereIn('phase', array_slice(status::PHASES, $steps[0], $steps[1] - $steps[0] + 1)));
        }

        $packages = $query->latest('updated_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (package $package) => [
                'id' => $package->id,
                'tracking_code' => $package->tracking_code,
                'receiver_name' => $package->order->receiver_name,
                'city' => $package->order->delivery_city,
                'province' => $package->province->name,
                'status' => $package->status->name,
                'status_color' => $package->status->color,
                'location' => $package->storageLocation?->label(),
                'desired_delivery_date' => $package->order->desired_delivery_date->format('d-m-Y'),
            ]);

        return Inertia::render('dc/index', [
            'center' => [
                'id' => $center->id,
                'name' => $center->name,
                'address' => "{$center->street} {$center->house_number}, {$center->postal_code} {$center->city}",
                'province' => $center->province->name,
            ],
            // Alleen de coördinator krijgt de lijst om te wisselen.
            'centers' => $user->seesAllDistributionCenters()
                ? distribution_center::query()->orderBy('name')->get(['id', 'name'])
                : [],
            'packages' => $packages,
            'filters' => ['zoek' => $search, 'provincie' => $provinceId, 'filter' => $scope],
            'provinces' => province::query()->orderBy('name')->get(['id', 'name']),
            'openTasks' => $this->openTasksFor($request->user()),
        ]);
    }

    /**
     * De scanpagina. Een scanner werkt als toetsenbord; zonder scanner of
     * bij een onleesbare QR-code typ je de code over.
     */
    public function scanner(): Response
    {
        return Inertia::render('scan', [
            'title' => 'Pakket scannen',
            'description' => 'Scan de QR-code op het pakket bij binnenkomst. Werkt de scanner of de QR-code niet? Typ dan de trackingcode in.',
            'action' => route('dc.scan.store'),
        ]);
    }

    /**
     * Verwerkt een scan. Bij binnenkomst in het distributiecentrum of bij het
     * lokale verzamelpunt wordt de status automatisch bijgewerkt en krijgt
     * het pakket een opslaglocatie in het rek van de juiste provincie.
     */
    public function scan(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:500']], ['code.required' => 'Scan of typ een trackingcode.']);

        $package = $this->findScanned($request->string('code')->toString());

        /** @var User $user */
        $user = $request->user();
        $step = $package->step();

        $message = match (true) {
            $step === status::ORDERED => 'Dit pakket is nog niet aangemeld door de verzender.',
            $step < status::ARRIVED_AT_DISTRIBUTION_CENTER => $this->receive($package, $user, status::SORTING_AT_DISTRIBUTION_CENTER),
            $step === status::TO_COLLECTION_POINT => $this->receive($package, $user, status::SORTING_AT_COLLECTION_POINT),
            default => 'Pakket gevonden. De status is niet veranderd.',
        };

        // Hoort het pakket niet bij het eigen centrum, dan mag de medewerker het niet openen.
        // (Opnieuw laden: bij binnenkomst heeft het net een plek in het rek gekregen.)
        $package->refresh();

        if (Gate::denies('viewAsDistributionCenter', $package)) {
            Inertia::flash('toast', ['type' => 'warning', 'message' => "Pakket {$package->tracking_code} hoort niet bij jouw distributiecentrum."]);

            return to_route('dc.index');
        }

        Inertia::flash('toast', ['type' => $step === status::ORDERED ? 'warning' : 'success', 'message' => $message]);

        return to_route('dc.packages.show', $package);
    }

    /**
     * Alle informatie over een pakket, met de acties die nu mogelijk zijn.
     */
    public function show(Request $request, package $package): Response
    {
        Gate::authorize('viewAsDistributionCenter', $package);

        $package->load([
            'status', 'order.user', 'sender', 'province', 'storageLocation.province', 'trip.courier', 'retour',
            'deviations.reporter',
            'statusLogs' => fn ($q) => $q->with(['status', 'user'])->latest()->latest('id'),
        ]);

        /** @var User $user */
        $user = $request->user();
        $step = $package->step();
        $canCheckout = isset(self::CHECKOUT_STEPS[$step]) && $user->hasRole(role::WAREHOUSE, role::ADMIN);

        return Inertia::render('dc/show', [
            'package' => [
                'id' => $package->id,
                'tracking_code' => $package->tracking_code,
                'package_number' => $package->package_number,
                'status' => $package->status->name,
                'status_color' => $package->status->color,
                'phase' => $package->status->phase,
                'step' => $step,
                'location' => $package->locationLabel(),
                'province' => $package->province->name,
                'receiver' => [
                    'name' => $package->order->receiver_name,
                    'address' => $package->order->addressLine(),
                    'email' => $package->receiverEmail(),
                    'phone' => $package->order->receiver_phone ?? $package->order->user?->phone_number,
                ],
                'sender' => [
                    'name' => $package->sender->name,
                    'address' => $package->sender->addressLine(),
                ],
                'description' => $package->order->description,
                'weight_kg' => $package->weight_kg,
                'dimensions' => $package->isRegistered() ? "{$package->length_cm} × {$package->width_cm} × {$package->height_cm} cm" : null,
                'desired_delivery_date' => $package->order->desired_delivery_date->format('d-m-Y'),
                'time_slot' => $package->order->time_slot,
                'courier' => $package->trip?->courier->name,
                'delivered_at' => $package->delivered_at?->format('d-m-Y H:i'),
                'delivered_to' => $package->delivered_to,
                'delivered_note' => $package->delivered_note,
                'invoiced_at' => $package->invoiced_at?->format('d-m-Y H:i'),
                'logs' => $package->statusLogs->map(fn (status_log $log) => [
                    'id' => $log->id,
                    'status' => $log->status->name,
                    'phase' => $log->status->phase,
                    'date' => $log->created_at?->format('d-m-Y H:i'),
                    'by' => $log->user->name ?? null,
                    'source' => $log->source,
                ]),
                'deviations' => $package->deviations->map(fn (deviation $d) => [
                    'id' => $d->id,
                    'type' => $d->label(),
                    'notes' => $d->notes,
                    'by' => $d->reporter->name,
                    'date' => $d->created_at?->format('d-m-Y H:i'),
                ]),
                'retour' => $package->retour ? [
                    'requested_at' => $package->retour->requested_at->format('d-m-Y'),
                    'is_paid' => $package->retour->is_paid,
                    'stage' => $package->retour->stage(),
                    'received' => $package->retour->received_at !== null,
                    'returned' => $package->retour->returned_at !== null,
                ] : null,
            ],
            'nextStep' => isset(self::MANUAL_STEPS[$step]) ? status::PHASES[self::MANUAL_STEPS[$step]] : null,
            'checkoutStep' => $canCheckout ? status::PHASES[self::CHECKOUT_STEPS[$step]] : null,
            'couriers' => $canCheckout ? $this->couriersFor($user, $package)->get(['id', 'name']) : [],
            'deviationTypes' => deviation::TYPES,
        ]);
    }

    /**
     * Zet het pakket een stap verder (bijvoorbeeld van sorteren naar klaarzetten).
     */
    public function advance(Request $request, package $package): RedirectResponse
    {
        Gate::authorize('viewAsDistributionCenter', $package);

        $step = $package->step();

        if (! isset(self::MANUAL_STEPS[$step])) {
            throw ValidationException::withMessages(['status' => 'Deze stap kan hier niet met de hand worden gezet.']);
        }

        DB::transaction(function () use ($request, $package, $step) {
            // Klaarzetten kan alleen als het pakket een plek heeft.
            if ($package->storage_id === null) {
                $package->storageLocation()->associate(storage_location::assign($package, distribution_center::forEmployee($request->user(), $package)));
            }

            $package->advanceTo(self::MANUAL_STEPS[$step], $request->user());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Status bijgewerkt: '.status::PHASES[self::MANUAL_STEPS[$step]]]);

        return to_route('dc.packages.show', $package);
    }

    /**
     * Uitschrijven: het pakket gaat van de plank mee met een koerier. Dit mag
     * de magazijnmedewerker doen.
     */
    public function checkout(Request $request, package $package): RedirectResponse
    {
        Gate::authorize('viewAsDistributionCenter', $package);
        abort_unless($request->user()->hasRole(role::WAREHOUSE, role::ADMIN), 403, 'Alleen een magazijnmedewerker mag pakketten uitschrijven.');

        $step = $package->step();

        if (! isset(self::CHECKOUT_STEPS[$step])) {
            throw ValidationException::withMessages(['courier_id' => 'Dit pakket staat nog niet klaar om uit te schrijven.']);
        }

        $validated = $request->validate([
            // Alleen een koerier van het eigen distributiecentrum.
            'courier_id' => ['required', 'integer', Rule::in($this->couriersFor($request->user(), $package)->pluck('id')->all())],
        ], [
            'courier_id.required' => 'Kies een koerier.',
            'courier_id.in' => 'Kies een koerier van dit distributiecentrum.',
        ]);

        $courier = User::query()->whereKey($validated['courier_id'])->firstOrFail();

        DB::transaction(function () use ($request, $package, $courier, $step) {
            $package->forceFill([
                'storage_id' => null,
                'trip_id' => trip::today($courier, $package->province_id)->id,
            ])->save();

            $package->advanceTo(self::CHECKOUT_STEPS[$step], $request->user());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "Uitgeschreven en meegegeven aan {$courier->name}."]);

        return to_route('dc.packages.show', $package);
    }

    /**
     * De ontvanger heeft het retourpakket naar het distributiecentrum gebracht.
     */
    public function receiveRetour(package $package): RedirectResponse
    {
        Gate::authorize('viewAsDistributionCenter', $package);
        abort_if($package->retour === null || $package->retour->received_at !== null, 422);

        $package->retour->update(['received_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Retour ontvangen.']);

        return back();
    }

    /**
     * Het retourpakket gaat terug naar de verzender.
     */
    public function returnToSender(package $package): RedirectResponse
    {
        Gate::authorize('viewAsDistributionCenter', $package);
        abort_if($package->retour === null || $package->retour->received_at === null || $package->retour->returned_at !== null, 422);

        $package->retour->update(['returned_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Het retourpakket is teruggestuurd naar de verzender.']);

        return back();
    }

    /**
     * Pakket binnen: status doorzetten tot sorteren en een plek in het rek geven.
     */
    /**
     * De koeriers aan wie een pakket meegegeven kan worden: die van het
     * centrum van de magazijnmedewerker. Voor de coördinator die van het
     * centrum waar het pakket nu ligt.
     *
     * @return HasMany<User, distribution_center>|Builder<User>
     */
    private function couriersFor(User $user, package $package): HasMany|Builder
    {
        $center = $user->seesAllDistributionCenters()
            ? distribution_center::forPackage($package)
            : $user->distributionCenter;

        return $center !== null
            ? $center->couriers()->orderBy('name')
            : User::query()->whereRaw('1 = 0');
    }

    private function receive(package $package, User $user, int $toStep): string
    {
        $location = DB::transaction(function () use ($package, $user, $toStep) {
            $location = storage_location::assign($package, distribution_center::forEmployee($user, $package));

            $package->forceFill(['storage_id' => $location->id, 'trip_id' => null])->save();
            $package->advanceTo($toStep, $user, 'system');

            return $location;
        });

        return 'Pakket binnen. Zet het op: '.$location->label().'.';
    }

    /**
     * Zoekt het pakket bij een gescande QR-code of ingetypte trackingcode.
     */
    private function findScanned(string $scanned): package
    {
        $code = package::trackingCodeFrom($scanned);
        $package = $code ? package::query()->where('tracking_code', $code)->first() : null;

        if ($package === null) {
            throw ValidationException::withMessages(['code' => 'Geen pakket gevonden met deze code. Controleer de code en probeer het opnieuw.']);
        }

        return $package;
    }

    /**
     * Het aantal open taken, voor de melding bovenaan het overzicht.
     */
    private function openTasksFor(User $user): int
    {
        $query = $user->hasRole(role::WAREHOUSE) ? $user->tasks() : task::query();

        return $query->whereNull('completed_at')->count();
    }
}
