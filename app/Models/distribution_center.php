<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Een distributiecentrum. Er is er een per provincie; het centrum in de
 * provincie van de ontvanger is ook het lokale verzamelpunt.
 *
 * @property int $id
 * @property int $province_id
 * @property string $name
 * @property string $street
 * @property string $house_number
 * @property string $postal_code
 * @property string $city
 * @property-read province $province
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
            ?? self::query()->where('province_id', $package->province_id)->first()
            ?? self::query()->orderBy('id')->first();
    }

    /**
     * Het distributiecentrum waar een pakket nu bij hoort: het centrum waar
     * het in het rek ligt, anders het centrum in de provincie van de ontvanger.
     */
    public static function forPackage(package $package): ?self
    {
        return $package->storageLocation->distributionCenter
            ?? self::query()->where('province_id', $package->province_id)->first();
    }

    /**
     * Ligt het pakket in dit centrum, moet het in de provincie van dit
     * centrum bezorgd worden, of is het meegegeven aan een koerier van dit
     * centrum? (Na het uitschrijven ligt het niet meer in het rek.)
     */
    public function hasPackage(package $package): bool
    {
        return $package->province_id === $this->province_id
            || $package->storageLocation?->distribution_center_id === $this->id
            || $package->trip?->courier?->distribution_center_id === $this->id;
    }

    /**
     * Elk centrum heeft minimaal één medewerker van deze rollen nodig.
     *
     * @var list<string>
     */
    public const REQUIRED_STAFF = [role::WAREHOUSE, role::COURIER];

    /**
     * Hoeveel medewerkers met deze rol bij dit centrum werken.
     */
    public function staffCount(string $roleName): int
    {
        return $this->employees()->whereHas('role', fn ($q) => $q->where('name', $roleName))->count();
    }

    /**
     * Is deze gebruiker de laatste magazijnmedewerker of koerier van zijn
     * centrum? Dan geeft dit een foutmelding terug, anders null.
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
