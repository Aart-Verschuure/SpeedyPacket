<?php

namespace App\Http\Controllers;

use App\Http\Requests\PackageDeliveryRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Mail\TrackingCodeMail;
use App\Models\deviation;
use App\Models\order;
use App\Models\package;
use App\Models\postcode_range;
use App\Models\role;
use App\Models\status;
use App\Models\status_log;
use App\Models\User;
use App\Support\Postcode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * De pagina's van de ontvanger: bestellen, bestellingen volgen en het
 * adres of de bezorgdatum wijzigen.
 */
class OrderController extends Controller
{
    /**
     * Overzicht van de bestellingen van de ingelogde ontvanger.
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $orders = package::query()
            ->with(['status', 'order', 'sender'])
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->paginate(10)
            ->through(fn (package $package) => [
                'id' => $package->id,
                'tracking_code' => $package->tracking_code,
                'description' => $package->order->description,
                'sender' => $package->sender->name,
                'status' => $package->status->name,
                'status_color' => $package->status->color,
                'desired_delivery_date' => $package->order->desired_delivery_date->format('d-m-Y'),
                'is_delivered' => $package->delivered_at !== null,
            ]);

        return Inertia::render('orders/index', ['orders' => $orders]);
    }

    /**
     * Formulier om iets te bestellen. Het adres is al ingevuld met de
     * gegevens van de registratie.
     */
    public function create(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('orders/create', [
            'senders' => User::query()
                ->whereHas('role', fn ($q) => $q->where('name', role::SENDER))
                ->orderBy('name')
                ->get(['id', 'name', 'city']),
            'defaults' => [
                'receiver_name' => $user->name,
                'delivery_street' => $user->street,
                'delivery_house_number' => $user->house_number,
                'delivery_postal_code' => $user->postalcode,
                'delivery_city' => $user->city,
            ],
        ]);
    }

    /**
     * Slaat de bestelling op. Het pakket krijgt meteen een trackingcode, die
     * de ontvanger per e-mail krijgt. Gewicht en afmetingen vult de
     * verzender later in bij het aanmelden.
     */
    public function store(StoreOrderRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $delivery = $request->deliveryData();
        $province = postcode_range::provinceFor($delivery['delivery_postal_code']);
        abort_if($province === null, 422);

        $package = DB::transaction(function () use ($user, $request, $delivery, $province) {
            $firstStatus = status::initial();

            $order = order::query()->create([
                ...$delivery,
                'user_id' => $user->id,
                'receiver_email' => $user->email,
                'receiver_phone' => $user->phone_number,
                'description' => $request->string('description')->toString(),
                'order_date' => now(),
                // Betalen is nog niet gekoppeld: de bestelling geldt direct als betaald.
                'is_paid' => true,
                'status' => 'betaald',
            ]);

            $package = package::query()->create([
                'order_id' => $order->id,
                'sender_id' => $request->integer('sender_id'),
                'status_id' => $firstStatus->id,
                'province_id' => $province->id,
                'package_number' => package::generatePackageNumber(),
                'tracking_code' => package::generateTrackingCode(),
                'expected_delivery_date' => $delivery['desired_delivery_date'],
            ]);

            $package->statusLogs()->create([
                'status_id' => $firstStatus->id,
                'user_id' => $user->id,
                'source' => 'system',
            ]);

            return $package;
        });

        TrackingCodeMail::sendFor($package);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bedankt voor je bestelling! Je krijgt een e-mail met de track & trace-code.']);

        return to_route('orders.show', $package);
    }

    /**
     * Een bestelling met de track & trace.
     */
    public function show(Request $request, package $package): Response
    {
        Gate::authorize('viewAsReceiver', $package);

        $package->load(['status', 'order', 'sender', 'retour', 'deviations', 'statusLogs' => fn ($q) => $q->with('status')->latest()->latest('id')]);

        /** @var User $user */
        $user = $request->user();

        return Inertia::render('orders/show', [
            'package' => [
                'id' => $package->id,
                'tracking_code' => $package->tracking_code,
                'description' => $package->order->description,
                'sender' => $package->sender->name,
                'status' => $package->status->name,
                'status_color' => $package->status->color,
                'step' => $package->step(),
                'receiver_name' => $package->order->receiver_name,
                'address' => $package->order->addressLine(),
                'desired_delivery_date' => $package->order->desired_delivery_date->format('d-m-Y'),
                'time_slot' => $package->order->time_slot,
                'price' => $package->price,
                'delivered_at' => $package->delivered_at?->format('d-m-Y H:i'),
                'delivered_to' => $package->delivered_to,
                'delivered_note' => $package->delivered_note,
                'logs' => $package->statusLogs->map(fn (status_log $log) => [
                    'id' => $log->id,
                    'status' => $log->status->name,
                    'phase' => $log->status->phase,
                    'date' => $log->created_at?->format('d-m-Y H:i'),
                ]),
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
                'retour_deadline' => $package->delivered_at?->addDays(package::RETOUR_DAYS)->format('d-m-Y'),
            ],
            'can' => [
                'changeDelivery' => $user->can('changeDelivery', $package),
                'changeAddress' => $package->canChangeAddress(),
                'requestRetour' => $user->can('requestRetour', $package),
            ],
        ]);
    }

    /**
     * Formulier om het adres of de bezorgdatum te wijzigen.
     */
    public function edit(package $package): Response
    {
        Gate::authorize('changeDelivery', $package);

        $package->load('order');

        return Inertia::render('orders/edit', [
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
            'canChangeAddress' => $package->canChangeAddress(),
        ]);
    }

    /**
     * Slaat het nieuwe adres en de nieuwe bezorgdatum op.
     */
    public function update(PackageDeliveryRequest $request, package $package): RedirectResponse
    {
        Gate::authorize('changeDelivery', $package);

        $delivery = $request->deliveryData();
        $order = $package->order;

        $addressChanged = $delivery['delivery_street'] !== $order->delivery_street
            || $delivery['delivery_house_number'] !== $order->delivery_house_number
            || ! Postcode::equals($delivery['delivery_postal_code'], $order->delivery_postal_code)
            || $delivery['delivery_city'] !== $order->delivery_city
            || $delivery['receiver_name'] !== $order->receiver_name;

        if ($addressChanged && ! $package->canChangeAddress()) {
            throw ValidationException::withMessages([
                'delivery_street' => 'Het pakket heeft het distributiecentrum al verlaten. Je kunt alleen de bezorgdatum en het tijdvak nog wijzigen.',
            ]);
        }

        DB::transaction(function () use ($package, $order, $delivery) {
            $order->update($delivery);

            $province = postcode_range::provinceFor($delivery['delivery_postal_code']);
            $changes = ['expected_delivery_date' => $delivery['desired_delivery_date']];

            // Ander rayon? Dan moet het pakket opnieuw gesorteerd worden.
            if ($province !== null && $province->id !== $package->province_id) {
                $changes['province_id'] = $province->id;
                $changes['storage_id'] = null;
            }

            $package->forceFill($changes)->save();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Je bezorggegevens zijn gewijzigd.']);

        return to_route('orders.show', $package);
    }
}
