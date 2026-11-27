<?php

namespace App\Support;

class Postcode
{
    /**
     * Regex voor een Nederlandse postcode, bijvoorbeeld "1234 AB" of "1234ab".
     */
    public const REGEX = '/^[1-9][0-9]{3}\s?[A-Za-z]{2}$/';

    /**
     * Zet een postcode om naar het vaste formaat "1234 AB".
     */
    public static function format(string $postcode): string
    {
        $clean = strtoupper((string) preg_replace('/\s+/', '', $postcode));

        return substr($clean, 0, 4).' '.substr($clean, 4);
    }

    /**
     * Vergelijkt twee postcodes, ongeacht spaties en hoofdletters.
     */
    public static function equals(string $a, string $b): bool
    {
        return self::format($a) === self::format($b);
    }

    /**
     * Geeft de vier cijfers van de postcode terug, bijvoorbeeld 1234.
     */
    public static function digits(string $postcode): int
    {
        return (int) substr(self::format($postcode), 0, 4);
    }
}
