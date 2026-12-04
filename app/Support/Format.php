<?php

namespace App\Support;

/**
 * Kleine hulpfuncties om bedragen en tijdvakken netjes in de views te tonen.
 */
class Format
{
    /** Tijdvakken zoals de klant ze ziet. */
    public const TIME_SLOTS = [
        'morning' => 'Ochtend (08:00 – 12:00)',
        'afternoon' => 'Middag (12:00 – 17:00)',
        'evening' => 'Avond (17:00 – 21:00)',
    ];

    /** Waar een pakket is afgeleverd. */
    public const DELIVERED_TO = [
        'receiver' => 'Ontvanger',
        'neighbor' => 'Buren',
        'returned' => 'Retour afzender',
        'broken' => 'Beschadigd',
        'package_pickup' => 'Ophaalpunt',
    ];

    /** Een bedrag in euro's, bijvoorbeeld "€ 6,95". */
    public static function price(string|int|float|null $price): string
    {
        return '€ '.number_format((float) $price, 2, ',', '.');
    }

    public static function timeSlot(?string $slot): string
    {
        return self::TIME_SLOTS[$slot] ?? (string) $slot;
    }

    /** "Buren – nr. 12" */
    public static function deliveredTo(?string $to, ?string $note = null): string
    {
        return (self::DELIVERED_TO[$to] ?? (string) $to).($note ? " – {$note}" : '');
    }
}
