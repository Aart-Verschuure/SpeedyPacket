<?php

namespace App\Http\Controllers;

use App\Models\package;
use App\Models\role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Het overzicht na het inloggen. Elke rol komt op de pagina waar hij
     * het meest mee werkt.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return match ($user->roleName()) {
            role::COORDINATOR, role::WAREHOUSE => to_route('dc.index'),
            role::COURIER => to_route('courier.index'),
            role::ADMIN => to_route('admin.users.index'),
            role::SENDER => $this->sender($user),
            default => $this->receiver($user),
        };
    }

    /**
     * Dashboard van de verzender: zijn aangemelde pakketten.
     */
    private function sender(User $user): Response
    {
        $total = $user->packages()->count();
        $delivered = $user->packages()->whereNotNull('delivered_at')->count();

        return Inertia::render('dashboard', [
            'role' => role::SENDER,
            'stats' => [
                'total' => $total,
                'on_the_way' => $total - $delivered,
                'delivered' => $delivered,
                'to_register' => $user->packages()->whereNull('weight_kg')->count(),
            ],
            'recent' => $this->recent($user->packages()->getQuery(), fn (package $p) => route('packages.show', $p)),
            'userName' => $user->name,
        ]);
    }

    /**
     * Dashboard van de ontvanger: zijn bestellingen.
     */
    private function receiver(User $user): Response
    {
        $query = fn () => package::query()->whereHas('order', fn ($q) => $q->where('user_id', $user->id));
        $total = $query()->count();
        $delivered = $query()->whereNotNull('delivered_at')->count();

        return Inertia::render('dashboard', [
            'role' => role::RECEIVER,
            'stats' => [
                'total' => $total,
                'on_the_way' => $total - $delivered,
                'delivered' => $delivered,
                'to_register' => 0,
            ],
            'recent' => $this->recent($query(), fn (package $p) => route('orders.show', $p)),
            'userName' => $user->name,
        ]);
    }

    /**
     * De 5 nieuwste pakketten.
     *
     * @param  Builder<package>  $query
     * @param  callable(package): string  $url
     * @return array<int, array{id: int, url: string, tracking_code: string, status: string, status_color: string, receiver_name: string, city: string, desired_delivery_date: string}>
     */
    private function recent(Builder $query, callable $url): array
    {
        return $query->with(['status', 'order'])
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (package $package) => [
                'id' => $package->id,
                'url' => $url($package),
                'tracking_code' => $package->tracking_code,
                'status' => $package->status->name,
                'status_color' => $package->status->color,
                'receiver_name' => $package->order->receiver_name,
                'city' => $package->order->delivery_city,
                'desired_delivery_date' => $package->order->desired_delivery_date->format('d-m-Y'),
            ])
            ->values()
            ->all();
    }
}
