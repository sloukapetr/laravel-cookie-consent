<?php

namespace SloukaPetr\CookieConsent;

class IpAddress
{
    public static function forLog(?string $ip, string $mode): ?string
    {
        if ($mode === 'none' || ! is_string($ip) || $ip === '') {
            return null;
        }

        if ($mode === 'full') {
            return $ip;
        }

        return self::anonymize($ip);
    }

    public static function anonymize(string $ip): ?string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            $parts[3] = '0';

            return implode('.', $parts);
        }

        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return null;
        }

        $packed = inet_pton($ip);

        if ($packed === false) {
            return null;
        }

        $masked = substr($packed, 0, 6).str_repeat("\0", 10);
        $result = inet_ntop($masked);

        return $result === false ? null : $result;
    }
}
