<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Een distributiecentrum. Het ligt in één provincie (province_id), maar kan
 * pakketten voor meerdere provincies verwerken (provinces). Het centrum dat
 * de provincie van de ontvanger bedient, is ook het lokale verzamelpunt.
 *
 * @property int $id
 * @property int $province_id
 * @property string $name
 * @property string $street
 * @property string $house_number
 * @property string $postal_code
 * @property string $city
 * @property-read province $province
 * @property-read Collection<int, province> $provinces
 */
class distribution_center extends Model
{
    protected $fillable = ['province_id', 'name', 'street', 'house_number', 'postal_code', 'city'];

    /**
     * Het distributiecentrum waar een medewerker het pakket verwerkt: zijn
     * eigen centrum, anders het centrum in de provincie van het pakket.
     */
    public static function forEmployee(User $user, package $package): ?self
    {
        return $user->distributionCenter
            ?? self::forProvince($package->province_id)
            ?? self::query()->orderBy('id')->first();
    }

    /**
     * Het distributiecentrum waar een pakket nu bij hoort: het centrum waar
     * het in het rek ligt, anders het centrum dat de provincie van de
     * ontvanger bedient.
     */
    public static function forPackage(package $package): ?self
    {
        return $package->storageLocation->distributionCenter
            ?? self::forProvince($package->province_id);
    }

    /**
     * Het centrum dat pakketten voor deze provincie verwerkt.
     */
    public static function forProvince(?int $provinceId): ?self
    {
        return self::query()->whereHas('provinces', fn ($q) => $q->whereKey($provinceId))->first();
    }

    /**
     * Hoort het pakket bij dit centrum? Dus: in het rek, bezorgadres in een
     * provincie van dit centrum, meegegeven aan een koerier van hier, of
     * hier verwerkt (bijvoorbeeld uitgeschreven aan een koerier van een
     * ander centrum).
     */
    public function hasPackage(package $package): bool
    {
        return $package->province->distribution_center_id === $this->id
            || $package->storageLocation?->distribution_center_id === $this->id
            || $package->trip?->courier?->distribution_center_id === $this->id
            || $package->statusLogs()->whereHas('user', fn ($q) => $q->where('distribution_center_id', $this->id))->exists();
    }

    /**
     * Elk centrum heeft minimaal één medewerker van deze rollen nodig.
     * Koeriers horen hier niet bij: elk centrum kan elke koerier kiezen.
     *
     * @var list<string>
     */
    public const REQUIRED_STAFF = [role::WAREHOUSE];

    /**
     * Hoeveel actieve medewerkers met deze rol bij dit centrum werken.
     */
    public function staffCount(string $roleName): int
    {
        return $this->employees()->active()->whereHas('role', fn ($q) => $q->where('name', $roleName))->count();
    }

    /**
     * Is deze gebruiker de laatste magazijnmedewerker van zijn centrum?
     * Dan geeft dit een foutmelding terug, anders null.
     */
    public static function lastStaffMessage(User $user): ?string
    {
        $roleName = $user->roleName();
        $center = $user->distributionCenter;

        if ($center === null || ! in_array($roleName, self::REQUIRED_STAFF, true) || $center->staffCount($roleName) > 1) {
            return null;
        }

        $label = mb_strtolower(role::LABELS[$roleName]);

        return "{$user->name} is de enige {$label} van {$center->name}. Koppel eerst een andere {$label} aan dit centrum.";
    }

    /**
     * De koeriers die bij dit centrum werken.
     *
     * @return HasMany<User, $this>
     */
    public function couriers(): HasMany
    {
        return $this->employees()->whereHas('role', fn ($q) => $q->where('name', role::COURIER));
    }

    /**
     * @return BelongsTo<province, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(province::class);
    }

    /**
     * De provincies waarvoor dit centrum pakketten verwerkt.
     *
     * @return HasMany<province, $this>
     */
    public function provinces(): HasMany
    {
        return $this->hasMany(province::class);
    }

    /**
     * Bijvoorbeeld "Groningen en Friesland".
     */
    public function provinceNames(): string
    {
        $names = $this->provinces->sortBy('name')->pluck('name');

        return $names->count() > 1
            ? $names->slice(0, -1)->implode(', ').' en '.$names->last()
            : (string) $names->first();
    }

    /**
     * @return HasMany<storage_location, $this>
     */
    public function storageLocations(): HasMany
    {
        return $this->hasMany(storage_location::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function employees(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
