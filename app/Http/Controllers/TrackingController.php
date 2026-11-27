<?php

namespace App\Http\Controllers;

use App\Models\package;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TrackingController extends Controller
{
    /**
     * Toon de track & trace pagina en zoek optioneel een pakket op.
     */
    public function __invoke(Request $request): Response
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:50'],
        ]);

        $code = strtoupper(trim($validated['code'] ?? ''));
        $package = null;

        if ($code !== '') {
            $found = package::query()
                ->with(['status', 'statusLogs' => fn ($query) => $query->with('status')->latest()])
                ->where('tracking_code', $code)
                ->first();

            if ($found) {
                $package = [
                    'tracking_code' => $found->tracking_code,
                    'package_number' => $found->package_number,
                    'status' => $found->status?->name,
                    'status_color' => $found->status?->color,
                    'expected_delivery_date' => $found->expected_delivery_date?->format('d-m-Y'),
                    'delivered_at' => $found->delivered_at?->format('d-m-Y H:i'),
                    'delivered_to' => $found->delivered_to,
                    'weight_kg' => $found->weight_kg,
                    'logs' => $found->statusLogs->map(fn ($log) => [
                        'id' => $log->id,
                        'status' => $log->status?->name,
                        'phase' => $log->status?->phase,
                        'date' => $log->created_at?->format('d-m-Y H:i'),
                    ]),
                ];
            }
        }

        return Inertia::render('volgen', [
            'code' => $code,
            'package' => $package,
        ]);
    }
}
