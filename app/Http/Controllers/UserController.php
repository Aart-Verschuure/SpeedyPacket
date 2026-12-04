<?php

namespace App\Http\Controllers;

use App\Models\distribution_center;
use App\Models\role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Accountbeheer voor de beheerder (alle gebruikers): rol en centrum wijzigen,
 * (de)activeren en 2FA resetten. Verwijderen kan hier niet, dat doet alleen
 * de gebruiker zelf.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('zoek')->toString());
        $roleName = $request->string('rol')->toString();
        $sort = $request->string('sorteer')->toString();

        $users = User::query()
            ->with(['role', 'distributionCenter'])
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->when(array_key_exists($roleName, role::LABELS), function ($q) use ($roleName) {
                // Een account zonder rol telt als ontvanger.
                $roleName === role::RECEIVER
                    ? $q->where(fn ($q) => $q->whereNull('role_id')->orWhereHas('role', fn ($r) => $r->where('name', $roleName)))
                    : $q->whereHas('role', fn ($r) => $r->where('name', $roleName));
            })
            // Sorteren op gedeactiveerd: "deactivated_at is null" is 0 voor
            // gedeactiveerde en 1 voor actieve accounts. Daarna op naam.
            ->when($sort === 'gedeactiveerd', fn ($q) => $q->orderByRaw('deactivated_at is null'))
            ->when($sort === 'actief', fn ($q) => $q->orderByRaw('deactivated_at is not null'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => role::LABELS[$user->roleName()],
                'distribution_center' => $user->distributionCenter?->name,
                'two_factor' => $user->hasTwoFactorEnabled(),
                'active' => $user->isActive(),
            ]);

        return view('admin.users.index', [
            'users' => $users,
            'filters' => ['zoek' => $search, 'rol' => $roleName, 'sorteer' => $sort],
            'roles' => role::LABELS,
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        return view('admin.users.edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone_number' => $user->phone_number,
                'address' => $user->addressLine(),
                'role' => $user->roleName(),
                'distribution_center_id' => $user->distribution_center_id,
                'two_factor' => $user->hasTwoFactorEnabled(),
                'deactivated_at' => $user->deactivated_at?->format('d-m-Y H:i'),
                'is_self' => $user->is($request->user()),
                'created_at' => $user->created_at?->format('d-m-Y'),
            ],
            'roles' => role::LABELS,
            'distributionCenters' => distribution_center::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Rol en distributiecentrum wijzigen. De inlognaam kan niet veranderd worden.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(array_keys(role::LABELS))],
            'distribution_center_id' => ['nullable', 'integer', Rule::exists(distribution_center::class, 'id')],
        ]);

        // Voorkom dat de laatste beheerder zichzelf buitensluit.
        if ($user->is($request->user()) && $validated['role'] !== role::ADMIN) {
            return back()->withErrors(['role' => 'Je kunt je eigen beheerdersrol niet weghalen.']);
        }

        // Elk distributiecentrum houdt minimaal één magazijnmedewerker en één koerier.
        $newCenterId = $validated['distribution_center_id'] ?? null;
        $leavesPost = $validated['role'] !== $user->roleName() || $newCenterId !== $user->distribution_center_id;

        if ($leavesPost && ($message = distribution_center::lastStaffMessage($user)) !== null) {
            return back()->withErrors(['distribution_center_id' => $message]);
        }

        $user->role()->associate(role::named($validated['role']));
        $user->distribution_center_id = $validated['distribution_center_id'] ?? null;
        $user->save();

        session()->flash('toast', ['type' => 'success', 'message' => "Het account van {$user->name} is bijgewerkt."]);

        return to_route('admin.users.index');
    }

    /**
     * Account blokkeren: de gebruiker kan niet meer inloggen en wordt bij
     * zijn volgende klik uitgelogd. Alle gegevens blijven bewaard.
     */
    public function deactivate(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['status' => 'Je kunt je eigen account niet deactiveren.']);
        }

        // Een centrum moet een actieve magazijnmedewerker houden.
        if (($message = distribution_center::lastStaffMessage($user)) !== null) {
            return back()->withErrors(['status' => $message]);
        }

        $user->forceFill(['deactivated_at' => now()])->save();

        session()->flash('toast', ['type' => 'success', 'message' => "Het account van {$user->name} is gedeactiveerd."]);

        return back();
    }

    public function activate(User $user): RedirectResponse
    {
        $user->forceFill(['deactivated_at' => null])->save();

        session()->flash('toast', ['type' => 'success', 'message' => "Het account van {$user->name} is weer actief."]);

        return back();
    }

    /**
     * Bijvoorbeeld als iemand zijn telefoon kwijt is: bij de volgende keer
     * inloggen stelt hij de tweestapsverificatie opnieuw in.
     */
    public function resetTwoFactor(User $user): RedirectResponse
    {
        $user->resetTwoFactor();

        session()->flash('toast', ['type' => 'success', 'message' => "De tweestapsverificatie van {$user->name} is gereset."]);

        return back();
    }
}
