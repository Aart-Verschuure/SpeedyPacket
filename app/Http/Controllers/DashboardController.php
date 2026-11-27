<?php

namespace App\Http\Controllers;

use App\Models\package;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Het overzicht dat de klant na het inloggen ziet.
     */
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $total = $user->packages()->count();
        $delivered = $user->packages()->whereNotNull('delivered_at')->count();

        $recent = $user->packages()
            ->with(['status', 'order'])
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (package $package) => [
                'id' => $package->id,
                'tracking_code' => $package->tracking_code,
                'status' => $package->status->name,
                'status_color' => $package->status->color,
                'receiver_name' => $package->order->receiver_name,
                'city' => $package->order->delivery_city,
                'desired_delivery_date' => $package->order->desired_delivery_date->format('d-m-Y'),
            ]);

        return Inertia::render('dashboard', [
            'stats' => [
                'total' => $total,
                'on_the_way' => $total - $delivered,
                'delivered' => $delivered,
            ],
            'recent' => $recent,
            'userName' => $user->name,
        ]);
    }
}
