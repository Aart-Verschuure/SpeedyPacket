<?php

namespace App\Policies;

use App\Models\package;
use App\Models\role;
use App\Models\status;
use App\Models\User;

/**
 * Wie mag wat met een pakket? Elke rol ziet alleen de informatie die hij
 * nodig heeft (PvE: "De verzender ziet maar een deel van de informatie").
 */
class PackagePolicy
{
    /**
     * De verzender ziet de pakketten die hij heeft aangemeld.
     */
    public function view(User $user, package $package): bool
    {
        return $package->sender_id === $user->id || $user->isAdmin();
    }

    /**
     * De ontvanger ziet de pakketten die hij heeft besteld.
     */
    public function viewAsReceiver(User $user, package $package): bool
    {
        return ($package->order->user_id !== null && $package->order->user_id === $user->id) || $user->isAdmin();
    }

    /**
     * Medewerkers van het distributiecentrum zien alle benodigde informatie.
     */
    public function viewAsDistributionCenter(User $user, package $package): bool
    {
        if ($user->seesAllDistributionCenters()) {
            return true;
        }

        // Een magazijnmedewerker ziet alleen de pakketten van zijn eigen centrum.
        return $user->hasRole(role::WAREHOUSE)
            && $user->distributionCenter !== null
            && $user->distributionCenter->hasPackage($package);
    }

    /**
     * De koerier ziet alleen de pakketten op zijn eigen ritten.
     */
    public function viewAsCourier(User $user, package $package): bool
    {
        return ($user->hasRole(role::COURIER) && $package->trip !== null && $package->trip->courier_id === $user->id)
            || $user->isAdmin();
    }

    /**
     * De verzender mag de zending wijzigen zolang hij nog niet verwerkt is.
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
     * De verzender meldt een bestelling aan door gewicht en afmetingen in te vullen.
     */
    public function register(User $user, package $package): bool
    {
        return $this->view($user, $package) && $package->step() === status::ORDERED;
    }

    /**
     * De verzender zet het pakket door: inpakken, sorteren, meegeven aan de koerier.
     */
    public function advanceAsSender(User $user, package $package): bool
    {
        return $this->view($user, $package)
            && $package->isRegistered()
            && $package->step() >= status::REGISTERED
            && $package->step() < status::TO_DISTRIBUTION_CENTER;
    }

    /**
     * Het verzendlabel kan geprint worden zodra het pakket is aangemeld.
     */
    public function printLabel(User $user, package $package): bool
    {
        return $this->view($user, $package) && $package->isRegistered();
    }

    /**
     * De ontvanger mag adres en bezorgdatum wijzigen tot het pakket onderweg is.
     */
    public function changeDelivery(User $user, package $package): bool
    {
        return $this->viewAsReceiver($user, $package) && $package->canChangeDeliveryDate();
    }

    /**
     * Een retour kan alleen voor een bezorgd pakket, binnen 30 dagen en maar een keer.
     */
    public function requestRetour(User $user, package $package): bool
    {
        return $this->viewAsReceiver($user, $package) && $package->canRequestRetour();
    }

    /**
     * De retourbon kan geprint worden door de ontvanger (en door de verzender,
     * die hem in het pakket stopt).
     */
    public function printRetourSlip(User $user, package $package): bool
    {
        return $this->viewAsReceiver($user, $package) || $this->view($user, $package);
    }

    /**
     * Afwijkingen worden vastgelegd door de koerier of het distributiecentrum.
     */
    public function reportDeviation(User $user, package $package): bool
    {
        return $this->viewAsDistributionCenter($user, $package) || $this->viewAsCourier($user, $package);
    }
}
