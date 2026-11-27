<?php

namespace App\Policies;

use App\Models\package;
use App\Models\User;

class PackagePolicy
{
    /**
     * Een klant mag alleen zijn eigen pakketten bekijken.
     */
    public function view(User $user, package $package): bool
    {
        return $package->sender_id === $user->id;
    }

    /**
     * Wijzigen kan alleen zolang het pakket nog niet verwerkt is.
     */
    public function update(User $user, package $package): bool
    {
        return $this->view($user, $package) && $package->isEditable();
    }

    /**
     * Annuleren kan alleen zolang het pakket nog niet verwerkt is.
     */
    public function delete(User $user, package $package): bool
    {
        return $this->update($user, $package);
    }

    /**
     * Een retour kan alleen voor een bezorgd pakket, en maar een keer.
     */
    public function requestRetour(User $user, package $package): bool
    {
        return $this->view($user, $package) && $package->canRequestRetour();
    }
}
