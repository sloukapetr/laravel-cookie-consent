<?php

namespace SloukaPetr\CookieConsent;

class CookieDuration
{
    public static function days(int $count): string
    {
        return self::unit('days', $count);
    }

    public static function hours(int $count): string
    {
        return self::unit('hours', $count);
    }

    public static function minutes(int $count): string
    {
        return self::unit('minutes', $count);
    }

    public static function months(int $count): string
    {
        return self::unit('months', $count);
    }

    public static function years(int $count): string
    {
        return self::unit('years', $count);
    }

    public static function untilBrowserCloses(): string
    {
        return (string) __('cookie-consent::cookie-consent.duration.session');
    }

    /**
     * Session lifetime is minutes. Whole days and whole hours use the larger unit.
     */
    public static function fromMinutes(int $minutes): string
    {
        if ($minutes < 1) {
            return self::untilBrowserCloses();
        }

        if ($minutes % 1440 === 0) {
            return self::days(intdiv($minutes, 1440));
        }

        if ($minutes % 60 === 0) {
            return self::hours(intdiv($minutes, 60));
        }

        return self::minutes($minutes);
    }

    public static function consent(int $acceptedDays, int $rejectedDays): string
    {
        if ($acceptedDays === $rejectedDays) {
            return self::consentPart($acceptedDays);
        }

        return (string) __('cookie-consent::cookie-consent.duration.consent', [
            'accepted' => self::consentPart($acceptedDays),
            'rejected' => self::consentPart($rejectedDays),
        ]);
    }

    /**
     * 365 and 366 days are twelve months. A multiple of 30 is that many months.
     */
    private static function consentPart(int $days): string
    {
        if ($days === 365 || $days === 366) {
            return self::months(12);
        }

        if ($days > 0 && $days % 30 === 0) {
            return self::months(intdiv($days, 30));
        }

        return self::days($days);
    }

    /**
     * English unit words ("400 days", "2 hours", "12 months") follow the locale.
     * A duration that is already translated is left as it is.
     */
    public static function translate(string $duration): string
    {
        $duration = trim($duration);

        if (in_array(strtolower($duration), ['session', 'until the browser closes', 'until browser close'], true)) {
            return self::untilBrowserCloses();
        }

        if (preg_match('/^(\d+)\s+(minute|minutes|hour|hours|day|days|month|months|year|years)$/i', $duration, $matches) !== 1) {
            return $duration;
        }

        $count = (int) $matches[1];

        return match (strtolower($matches[2])) {
            'minute', 'minutes' => self::minutes($count),
            'hour', 'hours' => self::hours($count),
            'day', 'days' => self::days($count),
            'month', 'months' => self::months($count),
            'year', 'years' => self::years($count),
            default => $duration,
        };
    }

    private static function unit(string $unit, int $count): string
    {
        return trans_choice('cookie-consent::cookie-consent.duration.'.$unit, $count, ['count' => $count]);
    }
}
