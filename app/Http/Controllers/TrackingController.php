<?php

namespace App\Http\Controllers;

use App\Models\package;
use App\Models\status;
use App\Models\status_log;
use App\Support\Postcode;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TrackingController extends Controller
{
    /**
     * Toon de track & trace pagina en zoek een pakket op.
     *
     * Om een pakket te zien zijn twee dingen nodig: de trackingcode en de
     * postcode van het bezorgadres. Zo kan niet iedereen die toevallig een
     * trackingcode raadt of vindt, zien waar het pakket naartoe gaat.
     */
    public function __invoke(Request $request): Response
    {
        $code = strtoupper(trim($request->string('code')->toString()));
        $postcode = trim($request->string('postcode')->toString());
        $searched = $code !== '' || $postcode !== '';

        if ($searched) {
            $request->validate([
                'code' => ['required', 'string', 'max:50'],
                'postcode' => ['required', 'string', 'regex:'.Postcode::REGEX],
            ], [
                'code.required' => 'Vul je trackingcode in.',
                'postcode.required' => 'Vul de postcode van het bezorgadres in.',
                'postcode.regex' => 'Vul een geldige postcode in, bijvoorbeeld 1234 AB.',
            ]);
        }

        $package = $searched ? $this->find($code, $postcode) : null;

        return Inertia::render('volgen', [
            'code' => $code,
            'postcode' => $postcode,
            'searched' => $searched,
            'package' => $package ? [
                'tracking_code' => $package->tracking_code,
                'status' => $package->status->name,
                'status_color' => $package->status->color,
                'step' => $package->status->step(),
                'total_steps' => count(status::PHASES),
                'city' => $package->order->delivery_city,
                'time_slot' => $package->order->time_slot,
                'expected_delivery_date' => $package->expected_delivery_date?->format('d-m-Y'),
                'delivered_at' => $package->delivered_at?->format('d-m-Y H:i'),
                'delivered_to' => $package->delivered_to,
                'logs' => $package->statusLogs->map(fn (status_log $log) => [
                    'id' => $log->id,
                    'status' => $log->status->name,
                    'phase' => $log->status->phase,
                    'date' => $log->created_at?->format('d-m-Y H:i'),
                ]),
            ] : null,
        ]);
    }

    /**
     * Zoekt het pakket bij de trackingcode en controleert de postcode.
     * Klopt een van de twee niet, dan geven we bewust hetzelfde resultaat
     * (niets gevonden), zodat niet te achterhalen is welke van de twee fout is.
     */
    private function find(string $code, string $postcode): ?package
    {
        $package = package::query()
            ->with(['status', 'order', 'statusLogs' => fn ($query) => $query->with('status')->latest()->latest('id')])
            ->where('tracking_code', $code)
            ->first();

        if ($package === null || ! Postcode::equals($package->order->delivery_postal_code, $postcode)) {
            return null;
        }

        return $package;
    }
}
