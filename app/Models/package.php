<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $order_id
 * @property int $sender_id
 * @property int $status_id
 * @property int $province_id
 * @property int|null $storage_id
 * @property int|null $trip_id
 * @property string $package_number
 * @property string $tracking_code
 * @property string|null $weight_kg
 * @property int|null $length_cm
 * @property int|null $width_cm
 * @property int|null $height_cm
 * @property string|null $price
 * @property Carbon|null $expected_delivery_date
 * @property string|null $delivered_to
 * @property string|null $delivered_note
 * @property Carbon|null $delivered_at
 * @property Carbon|null $invoiced_at
 * @property Carbon|null $created_at
 * @property-read order $order
 * @property-read User $sender
 * @property-read status $status
 * @property-read province $province
 * @property-read storage_location|null $storageLocation
 * @property-read trip|null $trip
 * @property-read retour|null $retour
 */
class package extends Model
{
    /**
     * Binnen zoveel dagen na bezorging kan de ontvanger een retour aanmelden.
     */
    public const RETOUR_DAYS = 30;

    /**
     * Waar de koerier het pakket heeft afgeleverd.
     */
    public const DELIVERED_TO = [
        'receiver' => 'Ontvanger',
        'neighbor' => 'Buren',
        'package_pickup' => 'Ophaalpunt',
    ];

    protected $fillable = [
        'order_id',
        'sender_id',
        'status_id',
        'province_id',
        'package_number',
        'tracking_code',
        'weight_kg',
        'length_cm',
        'width_cm',
        'height_cm',
        'price',
        'expected_delivery_date',
    ];

    protected $casts = [
        'weight_kg' => 'decimal:2',
        'price' => 'decimal:2',
        'expected_delivery_date' => 'date',
        'delivered_at' => 'datetime',
        'invoiced_at' => 'datetime',
    ];

    /**
     * Maakt een unieke trackingcode, bijvoorbeeld "SP482910375618".
     */
    public static function generateTrackingCode(): string
    {
        do {
            $code = 'SP'.random_int(100000, 999999).random_int(100000, 999999);
        } while (self::query()->where('tracking_code', $code)->exists());

        return $code;
    }

    /**
     * Maakt een uniek pakketnummer, bijvoorbeeld "PKG-20261127-4821".
     */
    public static function generatePackageNumber(): string
    {
        do {
            $number = 'PKG-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
        } while (self::query()->where('package_number', $number)->exists());

        return $number;
    }

    /**
     * Haalt de trackingcode uit gescande tekst. Een QR-code bevat meer
     * gegevens dan alleen de code; een handmatig ingetypte code kan
     * spaties of kleine letters bevatten.
     */
    public static function trackingCodeFrom(string $scanned): ?string
    {
        if (preg_match('/SP\d{12}/', strtoupper(str_replace(' ', '', $scanned)), $match) === 1) {
            return $match[0];
        }

        return null;
    }

    /**
     * Het stapnummer van de huidige status (0 t/m 14).
     */
    public function step(): int
    {
        return $this->status->step();
    }

    /**
     * Zet het pakket door naar een volgende status. Een status kan alleen
     * vooruit: terugzetten naar een eerdere status geeft een fout.
     * Tussenliggende stappen worden ook vastgelegd, zodat de track & trace
     * altijd de hele route laat zien.
     *
     * @throws DomainException
     */
    public function advanceTo(int $step, ?User $by = null, string $source = 'employee'): void
    {
        $current = $this->step();

        if ($step <= $current) {
            throw new DomainException('Een status kan alleen vooruit, niet terug.');
        }

        if ($step > status::DELIVERED) {
            throw new DomainException('Deze status bestaat niet.');
        }

        DB::transaction(function () use ($current, $step, $by, $source) {
            for ($next = $current + 1; $next <= $step; $next++) {
                $this->statusLogs()->create([
                    'status_id' => status::forStep($next)->id,
                    'user_id' => $by->id ?? $this->sender_id,
                    'source' => $source,
                ]);
            }

            $this->status()->associate(status::forStep($step));
            $this->save();
        });
    }

    /**
     * Heeft de verzender gewicht en afmetingen ingevuld?
     */
    public function isRegistered(): bool
    {
        return $this->weight_kg !== null;
    }

    /**
     * Mag de verzender deze zending nog wijzigen of annuleren?
     */
    public function isEditable(): bool
    {
        return $this->step() <= status::LAST_EDITABLE_STEP;
    }

    /**
     * Mag de ontvanger het bezorgadres nog wijzigen? Dat kan zolang het
     * pakket het distributiecentrum nog niet heeft verlaten, want daarna is
     * het al naar de provincie van het oude adres onderweg.
     */
    public function canChangeAddress(): bool
    {
        return $this->step() < status::TO_COLLECTION_POINT;
    }

    /**
     * Mag de ontvanger de bezorgdatum nog wijzigen? Dat kan tot de koerier
     * met het pakket onderweg is.
     */
    public function canChangeDeliveryDate(): bool
    {
        return $this->step() < status::OUT_FOR_DELIVERY;
    }

    /**
     * Kan er voor dit pakket een retour worden aangemeld? Alleen binnen
     * 30 dagen na bezorging, en maar een keer.
     */
    public function canRequestRetour(): bool
    {
        return $this->delivered_at !== null
            && $this->delivered_at->greaterThanOrEqualTo(now()->subDays(self::RETOUR_DAYS))
            && ! $this->retour()->exists();
    }

    /**
     * Het e-mailadres van de ontvanger: van zijn account, of het adres dat
     * de verzender heeft ingevuld.
     */
    public function receiverEmail(): ?string
    {
        return $this->order->user->email ?? $this->order->receiver_email;
    }

    /**
     * De opslaglocatie als tekst, bijvoorbeeld
     * "Zeeland – links – rek 6 – plank 4 – pakket PKG-20261127-AB12C".
     */
    public function locationLabel(): ?string
    {
        if ($this->storageLocation === null) {
            return null;
        }

        return $this->storageLocation->label().' – pakket '.$this->package_number;
    }

    /**
     * De tekst in de QR-code op het verzendlabel. Hierin staan de gegevens
     * die het distributiecentrum en de koerier nodig hebben.
     */
    public function qrPayload(): string
    {
        $order = $this->order;

        return implode("\n", [
            'SpeedyPacket',
            'Track: '.$this->tracking_code,
            'Pakket: '.$this->package_number,
            'Naar: '.$order->receiver_name,
            'Adres: '."{$order->delivery_street} {$order->delivery_house_number}, {$order->delivery_postal_code} {$order->delivery_city}",
            'Provincie: '.$this->province->name,
            'Van: '.$this->sender->name,
            'Gewicht: '.$this->weight_kg.' kg',
        ]);
    }

    /**
     * @return BelongsTo<order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(order::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * @return BelongsTo<status, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(status::class);
    }

    /**
     * @return BelongsTo<province, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(province::class);
    }

    /**
     * @return BelongsTo<storage_location, $this>
     */
    public function storageLocation(): BelongsTo
    {
        return $this->belongsTo(storage_location::class, 'storage_id');
    }

    /**
     * Alleen de pakketten van één distributiecentrum: die er in het rek
     * liggen, die in de provincie van dat centrum bezorgd moeten worden, of
     * die meegegeven zijn aan een koerier van dat centrum.
     * Hetzelfde als distribution_center::hasPackage(), maar dan als query.
     *
     * @param  Builder<package>  $query
     */
    #[Scope]
    protected function inDistributionCenter(Builder $query, distribution_center $center): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('province_id', $center->province_id)
            ->orWhereHas('storageLocation', fn (Builder $s) => $s->where('distribution_center_id', $center->id))
            ->orWhereHas('trip.courier', fn (Builder $c) => $c->where('distribution_center_id', $center->id)));
    }

    /**
     * @return BelongsTo<trip, $this>
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(trip::class);
    }

    /**
     * @return HasMany<status_log, $this>
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(status_log::class);
    }

    /**
     * @return HasMany<deviation, $this>
     */
    public function deviations(): HasMany
    {
        return $this->hasMany(deviation::class);
    }

    /**
     * @return HasOne<retour, $this>
     */
    public function retour(): HasOne
    {
        return $this->hasOne(retour::class);
    }
}
