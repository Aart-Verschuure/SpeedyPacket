<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\package;
use App\Models\retour;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * API voor het facturatiesysteem: geeft de bezorgde pakketten en retouren
 * terug en markeert ze als gefactureerd, zodat niets dubbel gefactureerd
 * wordt. Retourkosten komen apart mee.
 */
class BillingController extends Controller
{
    public function __invoke(): JsonResponse
    {
        [$packages, $retours] = DB::transaction(function () {
            $now = now();

            $packages = package::query()
                ->with(['order', 'sender'])
                ->whereNotNull('delivered_at')
                ->whereNull('invoiced_at')
                ->lockForUpdate()
                ->get();

            $retours = retour::query()
                ->with(['package.order', 'package.sender'])
                ->where('is_paid', true)
                ->whereNull('invoiced_at')
                ->lockForUpdate()
                ->get();

            package::query()->whereKey($packages->modelKeys())->update(['invoiced_at' => $now]);
            retour::query()->whereKey($retours->modelKeys())->update(['invoiced_at' => $now]);

            return [$packages, $retours];
        });

        return response()->json([
            'pakketten' => $packages->map(fn (package $p) => [
                'trackingcode' => $p->tracking_code,
                'pakketnummer' => $p->package_number,
                'verzender' => ['id' => $p->sender_id, 'naam' => $p->sender->name, 'email' => $p->sender->email],
                'ontvanger' => $p->order->receiver_name,
                'gewicht_kg' => $p->weight_kg,
                'prijs' => $p->price,
                'bezorgd_op' => $p->delivered_at?->toIso8601String(),
            ])->values(),
            'retouren' => $retours->map(fn (retour $r) => [
                'retourcode' => $r->code(),
                'trackingcode' => $r->package->tracking_code,
                'ontvanger' => $r->package->order->receiver_name,
                'verzender' => $r->package->sender->name,
                'kosten' => $r->cost,
                'aangemeld_op' => $r->requested_at->toIso8601String(),
            ])->values(),
        ]);
    }
}
