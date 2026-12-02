<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property int|null $role_id
 * @property int|null $distribution_center_id
 * @property string $name
 * @property string|null $username
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property Carbon|null $deactivated_at gezet door de beheerder; dan kan de gebruiker niet inloggen
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $street
 * @property string|null $house_number
 * @property string|null $postalcode
 * @property string|null $city
 * @property string|null $phone_number
 * @property-read role|null $role
 * @property-read distribution_center|null $distributionCenter
 */
#[Fillable(['name', 'username', 'email', 'password', 'street', 'house_number', 'postalcode', 'city', 'phone_number'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    /**
     * De naam van de rol, bijvoorbeeld "verzender". Een account zonder rol
     * is een gewone ontvanger (klant).
     */
    public function roleName(): string
    {
        return $this->role->name ?? role::RECEIVER;
    }

    /**
     * Heeft de gebruiker een van deze rollen?
     */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->roleName(), $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(role::ADMIN);
    }

    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    /**
     * Alleen accounts die niet gedeactiveerd zijn.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('deactivated_at');
    }

    /**
     * Haalt de tweestapsverificatie weg, bijvoorbeeld als iemand zijn telefoon
     * kwijt is. Bij de volgende keer inloggen moet hij die opnieuw instellen.
     * Rechtstreeks opgeslagen (zonder Fortify-events), zodat het bij
     * TWO_FACTOR_PER_ROLE niet de 2FA van de hele rol weghaalt.
     */
    public function resetTwoFactor(): void
    {
        $this->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    /**
     * Coördinator en beheerder zien alle centra, de rest alleen het eigen centrum.
     */
    public function seesAllDistributionCenters(): bool
    {
        return $this->hasRole(role::COORDINATOR, role::ADMIN);
    }

    /**
     * Heeft de gebruiker tweestapsverificatie ingesteld en bevestigd?
     */
    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /**
     * Het adres van de gebruiker op één regel, of null als het niet is ingevuld.
     */
    public function addressLine(): ?string
    {
        if (! $this->street) {
            return null;
        }

        return trim("{$this->street} {$this->house_number}, {$this->postalcode} {$this->city}");
    }

    /**
     * @return BelongsTo<role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(role::class);
    }

    /**
     * Het distributiecentrum waar een medewerker werkt.
     *
     * @return BelongsTo<distribution_center, $this>
     */
    public function distributionCenter(): BelongsTo
    {
        return $this->belongsTo(distribution_center::class);
    }

    /**
     * De pakketten die deze gebruiker (als verzender) heeft aangemeld.
     *
     * @return HasMany<package, $this>
     */
    public function packages(): HasMany
    {
        return $this->hasMany(package::class, 'sender_id');
    }

    /**
     * De bestellingen die deze gebruiker (als ontvanger) heeft geplaatst.
     *
     * @return HasMany<order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(order::class);
    }

    /**
     * De ritten van een koerier.
     *
     * @return HasMany<trip, $this>
     */
    public function trips(): HasMany
    {
        return $this->hasMany(trip::class, 'courier_id');
    }

    /**
     * De taken die een magazijnmedewerker heeft gekregen.
     *
     * @return HasMany<task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(task::class, 'employee_id');
    }
}
