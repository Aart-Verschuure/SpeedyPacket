<?php

namespace App\Http\Controllers;

use App\Models\deviation;
use App\Models\package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Afwijkingen in het proces vastleggen, door de koerier of het
 * distributiecentrum (bijvoorbeeld: ontvanger niet thuis, pakket kapot).
 */
class DeviationController extends Controller
{
    public function store(Request $request, package $package): RedirectResponse
    {
        Gate::authorize('reportDeviation', $package);

        $validated = $request->validate([
            'type' => ['required', Rule::in(array_keys(deviation::TYPES))],
            'notes' => ['nullable', 'string', 'max:1000', 'required_if:type,other'],
        ], [
            'type.required' => 'Kies wat er aan de hand is.',
            'notes.required_if' => 'Beschrijf de afwijking.',
        ]);

        $package->deviations()->create([
            ...$validated,
            'reported_by' => $request->user()->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'De afwijking is vastgelegd.']);

        return back();
    }
}
