<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $phase
 * @property string $color
 */
class status extends Model
{
    /**
     * Alle fases die een pakket doorloopt, in de juiste volgorde.
     */
    public const PHASES = [
        'Besteld (= betaald)',
        'Aangemeld bij verzender',
        'Inpakken door verzender',
        'Sorteren door verzender',
        'Verzending door koerier naar distributiecentrum',
        'Afgeleverd bij distributiecentrum',
        'Aangemeld bij distributiecentrum',
        'Sorteren in distributiecentrum',
        'Klaarzetten in distributiecentrum',
        'Meegegeven aan koerier naar lokaal verzamelpunt (provincie)',
        'Afgegeven bij lokaal verzamelpunt',
        'Sorteren bij verzamelpunt',
        'Klaarzetten bij verzamelpunt',
        'Onderweg met koerier naar klant',
        'Afgeleverd bij klant (of bij buren / ophaalpunt)',
    ];

    // De stapnummers, zodat in de code leesbaar is welke fase bedoeld wordt.
    public const ORDERED = 0;

    public const REGISTERED = 1;

    public const PACKING = 2;

    public const SORTING_AT_SENDER = 3;

    public const TO_DISTRIBUTION_CENTER = 4;

    public const ARRIVED_AT_DISTRIBUTION_CENTER = 5;

    public const REGISTERED_AT_DISTRIBUTION_CENTER = 6;

    public const SORTING_AT_DISTRIBUTION_CENTER = 7;

    public const READY_AT_DISTRIBUTION_CENTER = 8;

    public const TO_COLLECTION_POINT = 9;

    public const ARRIVED_AT_COLLECTION_POINT = 10;

    public const SORTING_AT_COLLECTION_POINT = 11;

    public const READY_AT_COLLECTION_POINT = 12;

    public const OUT_FOR_DELIVERY = 13;

    public const DELIVERED = 14;

    /**
     * Tot en met deze fase mag de verzender de zending nog wijzigen of annuleren.
     */
    public const LAST_EDITABLE_STEP = self::REGISTERED;

    protected $fillable = ['name', 'phase', 'color'];

    /**
     * De eerste status die een nieuw pakket krijgt.
     */
    public static function initial(): self
    {
        return self::forStep(self::ORDERED);
    }

    /**
     * De status die bij een stapnummer hoort.
     */
    public static function forStep(int $step): self
    {
        return self::query()->where('phase', self::PHASES[$step])->firstOrFail();
    }

    /**
     * Het stapnummer van deze status (0 t/m 14).
     */
    public function step(): int
    {
        $step = array_search($this->phase, self::PHASES, true);

        return $step === false ? 0 : $step;
    }

    /**
     * @return HasMany<package, $this>
     */
    public function packages(): HasMany
    {
        return $this->hasMany(package::class);
    }
}
