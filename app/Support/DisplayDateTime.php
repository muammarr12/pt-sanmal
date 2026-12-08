<?php

namespace App\Support;

use App\Enums\AppTimezone;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class DisplayDateTime
{
    public static function timezone(?string $timezone = null): string
    {
        if ($timezone !== null) {
            $trimmed = trim($timezone);

            if ($trimmed !== '') {
                return $trimmed;
            }
        }

        return (string) config('sanmal.reporting_timezone', AppTimezone::Wita->value);
    }

    public static function abbreviation(?string $timezone = null): string
    {
        return AppTimezone::abbreviationFor(self::timezone($timezone));
    }

    public static function date(CarbonInterface|string|null $date, bool $full = false): ?string
    {
        if ($date === null || $date === '') {
            return null;
        }

        $resolved = $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)
            : CarbonImmutable::parse($date);

        return $resolved->locale('id')->translatedFormat($full ? 'd F Y' : 'd M Y');
    }

    public static function format(
        CarbonInterface|string|null $timestamp,
        string $format = 'd M Y, H:i',
        ?string $timezone = null,
        bool $withZone = true,
    ): ?string {
        if ($timestamp === null || $timestamp === '') {
            return null;
        }

        $resolved = self::timezone($timezone);
        $immutable = $timestamp instanceof CarbonInterface
            ? CarbonImmutable::instance($timestamp)
            : CarbonImmutable::parse($timestamp);

        $formatted = $immutable->setTimezone($resolved)->locale('id')->translatedFormat($format);

        return $withZone ? $formatted.' '.self::abbreviation($resolved) : $formatted;
    }

    public static function dateTime(
        CarbonInterface|string|null $timestamp,
        ?string $timezone = null,
        bool $withSeconds = false,
    ): string {
        return self::format($timestamp, $withSeconds ? 'd M Y, H:i:s' : 'd M Y, H:i', $timezone) ?? '—';
    }

    public static function numeric(CarbonInterface|string|null $timestamp, ?string $timezone = null): string
    {
        return self::format($timestamp, 'd M Y, H:i', $timezone) ?? '—';
    }

    public static function timeOnly(CarbonInterface|string|null $timestamp, ?string $timezone = null): string
    {
        return self::format($timestamp, 'H:i', $timezone) ?? '—';
    }
}
