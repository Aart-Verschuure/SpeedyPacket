<?php

namespace App\Http\Controllers;

use App\Models\distribution_center;
use App\Models\role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Accountbeheer voor de systeembeheerder. Alle gebruikers (ook verzenders
 * en ontvangers) staan hier en worden van hieruit beheerd. Verwijderen kan
 * hier niet: gegevens verwijdert alleen de gebruiker zelf.
 */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('zoek')->toString());
        $roleName = $request->string('rol')->toString();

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
            ]);

        return Inertia::render('admin/users/index', [
            'users' => $users,
            'filters' => ['zoek' => $search, 'rol' => $roleName],
            'roles' => role::LABELS,
        ]);
    }

    public function edit(User $user): Response
    {
        return Inertia::render('admin/users/edit', [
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

        Inertia::flash('toast', ['type' => 'success', 'message' => "Het account van {$user->name} is bijgewerkt."]);

        return to_route('admin.users.index');
    }
}
