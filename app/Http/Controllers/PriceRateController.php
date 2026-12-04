<?php

namespace App\Http\Controllers;

use App\Models\price_rate;
use Illuminate\Contracts\View\View;

/**
 * De prijstabel, zodat de verzender ziet wat een pakket kost per
 * gewicht en afmeting.
 */
class PriceRateController extends Controller
{
    public function index(): View
    {
        return view('rates', [
            'rates' => price_rate::query()
                ->orderBy('price')
                ->get(['id', 'max_weight_kg', 'max_size_cm', 'price']),
        ]);
    }
}
