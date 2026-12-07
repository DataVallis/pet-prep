<?php

namespace App\Support;

use DateTimeZone;
use Locale;
use Throwable;

/**
 * Where a family is, for the admin and the investor statistics (David
 * 2026-12-07) — derived only from the family's IANA time zone, which the
 * app already sends from the phone at sign-up (device zone). No IP address,
 * no GPS, no new data: the zone gives the country (tz database
 * `country_code`) and the zone's reference city (e.g. "Ljubljana" for
 * Europe/Ljubljana — a region, not the family's real town).
 */
final class FamilyLocation
{
    /** ISO 3166-1 alpha-2 code of the zone's country, or null (UTC, Etc/…, unknown). */
    public static function countryCode(?string $timezone): ?string
    {
        if ($timezone === null || $timezone === '') {
            return null;
        }

        try {
            $code = (new DateTimeZone($timezone))->getLocation()['country_code'] ?? null;
        } catch (Throwable) {
            return null;
        }

        return is_string($code) && preg_match('/^[A-Z]{2}$/', $code) === 1 ? $code : null;
    }

    /** Country name in the admin's language, e.g. "Slovenija" / "Slovenia". */
    public static function countryName(?string $code, ?string $locale = null): string
    {
        if ($code === null) {
            return __('admin.location.unknown');
        }

        $name = class_exists(Locale::class) ? Locale::getDisplayRegion('-'.$code, $locale ?? app()->getLocale()) : '';

        return $name !== '' && $name !== $code ? $name : $code;
    }

    /** Flag emoji from the two regional-indicator letters ("" when unknown). */
    public static function flag(?string $code): string
    {
        if ($code === null) {
            return '';
        }

        return mb_chr(0x1F1E6 + ord($code[0]) - 65).mb_chr(0x1F1E6 + ord($code[1]) - 65);
    }

    /** The zone's reference city, e.g. "New York" for America/New_York. */
    public static function zoneCity(?string $timezone): ?string
    {
        if ($timezone === null || ! str_contains($timezone, '/')) {
            return null;
        }

        $parts = explode('/', $timezone);

        return str_replace('_', ' ', (string) end($parts));
    }

    /** "🇸🇮 Slovenia · Ljubljana" — the one-line label used across the admin. */
    public static function label(?string $timezone, bool $withCity = true): string
    {
        $code = self::countryCode($timezone);
        $label = trim(self::flag($code).' '.self::countryName($code));
        $city = $withCity ? self::zoneCity($timezone) : null;

        return $city !== null && $code !== null ? "{$label} · {$city}" : $label;
    }
}
