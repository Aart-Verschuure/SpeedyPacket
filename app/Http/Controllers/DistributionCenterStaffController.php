<?php

namespace App\Http\Controllers;

use App\Models\distribution_center;
use App\Models\role;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Overzicht voor de coördinator: hoeveel magazijnmedewerkers en koeriers
 * werken er bij elk distributiecentrum? Alleen bekijken; aanpassen doet de
 * beheerder bij Gebruikers.
 */
class DistributionCenterStaffController extends Controller
{
    public function index(): Response
    {
        $centers = distribution_center::query()
            ->with(['province', 'employees' => fn ($q) => $q->with('role')->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->map(function (distribution_center $center) {
                $people = fn (string $roleName) => $center->employees
                    ->filter(fn (User $user) => $user->roleName() === $roleName)
                    ->map(fn (User $user) => ['id' => $user->id, 'name' => $user->name, 'username' => $user->username])
                    ->values()
                    ->all();

                return [
                    'id' => $center->id,
                    'name' => $center->name,
                    'city' => $center->city,
                    'province' => $center->province->name,
                    'warehouse' => $people(role::WAREHOUSE),
                    'couriers' => $people(role::COURIER),
                    'coordinators' => $people(role::COORDINATOR),
                ];
            })
            ->values()
            ->all();

        return Inertia::render('dc/staff', [
            'centers' => $centers,
        ]);
    }
}
