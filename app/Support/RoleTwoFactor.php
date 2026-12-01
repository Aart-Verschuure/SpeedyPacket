<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Testhulp: één tweestapsverificatie per rol. Stelt één koerier 2FA in, dan
 * krijgen alle koeriers dezelfde sleutel en herstelcodes; zo log je met één
 * code in je authenticator-app in op elk koeriersaccount. Hetzelfde geldt
 * voor de andere rollen.
 *
 * Staat aan met TWO_FACTOR_PER_ROLE=true in .env en werkt nooit in productie.
 */
class RoleTwoFactor
{
    private const COLUMNS = ['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'];

    public static function enabled(): bool
    {
        return (bool) config('fortify.two_factor_per_role') && ! app()->isProduction();
    }

    /**
     * Zet de 2FA van deze gebruiker (ingesteld, uitgezet of nieuwe
     * herstelcodes) over op alle andere gebruikers met dezelfde rol.
     */
    public static function shareFrom(Authenticatable $user): void
    {
        if (! self::enabled() || ! $user instanceof User || $user->role_id === null) {
            return;
        }

        $user->refresh();

        // Ruwe (versleutelde) waarden kopiëren, zonder model-events.
        self::sameRole($user)->update(
            array_intersect_key($user->getRawOriginal(), array_flip(self::COLUMNS)),
        );
    }

    /**
     * Geeft een gebruiker zonder 2FA de 2FA van zijn rol, als een collega met
     * dezelfde rol die al heeft ingesteld. Geeft true terug als dat lukte.
     */
    public static function adoptFor(User $user): bool
    {
        if (! self::enabled() || $user->role_id === null) {
            return false;
        }

        $source = self::sameRole($user)->whereNotNull('two_factor_confirmed_at')->first();

        if ($source === null) {
            return false;
        }

        $user->setRawAttributes(
            array_merge($user->getAttributes(), array_intersect_key($source->getRawOriginal(), array_flip(self::COLUMNS))),
        );
        $user->save();

        return true;
    }

    /**
     * @return Builder<User>
     */
    private static function sameRole(User $user): Builder
    {
        return User::query()->where('role_id', $user->role_id)->whereKeyNot($user->getKey());
    }
}
