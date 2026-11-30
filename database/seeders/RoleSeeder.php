<?php

namespace Database\Seeders;

use App\Models\role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * De 6 rollen uit het PvE.
     */
    public function run(): void
    {
        foreach (role::LABELS as $name => $label) {
            role::query()->updateOrCreate(['name' => $name], ['label' => $label]);
        }
    }
}
