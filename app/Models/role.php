<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * De 6 rollen uit het PvE.
 *
 * @property int $id
 * @property string $name
 * @property string|null $label
 */
class role extends Model
{
    public const RECEIVER = 'ontvanger';

    public const SENDER = 'verzender';

    public const COORDINATOR = 'coordinator';

    public const WAREHOUSE = 'magazijnmedewerker';

    public const COURIER = 'koerier';

    public const ADMIN = 'beheerder';

    /**
     * Alle rollen met de naam die de gebruiker ziet.
     */
    public const LABELS = [
        self::RECEIVER => 'Ontvanger',
        self::SENDER => 'Verzender',
        self::COORDINATOR => 'Coördinator distributiecentrum',
        self::WAREHOUSE => 'Magazijnmedewerker',
        self::COURIER => 'Koerier',
        self::ADMIN => 'Systeembeheerder',
    ];

    /**
     * Deze rollen kies je zelf bij het registreren. De andere rollen
     * worden door de systeembeheerder toegekend.
     */
    public const SELF_REGISTER = [self::RECEIVER, self::SENDER];

    /**
     * Medewerkers van het distributiecentrum.
     */
    public const DISTRIBUTION_CENTER = [self::COORDINATOR, self::WAREHOUSE];

    protected $fillable = ['name', 'label'];

    /**
     * Haalt de rol met deze naam op en maakt hem aan als hij nog niet bestaat.
     */
    public static function named(string $name): self
    {
        return self::query()->firstOrCreate(['name' => $name], ['label' => self::LABELS[$name] ?? $name]);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
