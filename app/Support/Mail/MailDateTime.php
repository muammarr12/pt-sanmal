<?php

namespace App\Support\Mail;

use App\Enums\AppTimezone;
use Carbon\CarbonInterface;

final class MailDateTime
{
    /**
     * Format a timestamp into a human-readable Indonesian datetime in the reporting timezone.
     *
     * Example: "7 Desember 2026 pukul 21.56 WITA".
     */
    public static function format(CarbonInterface $timestamp, ?string $timezone = null): string
    {
        $resolvedTimezone = $timezone ?? (string) config('sanmal.reporting_timezone', AppTimezone::Wita->value);
        $local = $timestamp->copy()->setTimezone($resolvedTimezone)->locale('id');
        $abbreviation = AppTimezone::abbreviationFor($resolvedTimezone);

        return $local->translatedFormat('j F Y').' pukul '.$local->format('H.i').' '.$abbreviation;
    }
}
