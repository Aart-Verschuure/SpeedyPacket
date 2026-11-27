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

    /**
     * Tot en met deze fase mag de klant de zending nog wijzigen of annuleren.
     */
    public const LAST_EDITABLE_STEP = 1;

    protected $fillable = ['name', 'phase', 'color'];

    /**
     * De eerste status die een nieuw pakket krijgt.
     */
    public static function initial(): self
    {
        return self::query()->where('phase', self::PHASES[0])->firstOrFail();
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
