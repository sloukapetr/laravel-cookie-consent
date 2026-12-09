<?php

namespace SloukaPetr\CookieConsent;

use InvalidArgumentException;

class UnknownServiceException extends InvalidArgumentException
{
    public static function forKey(string $key): self
    {
        return new self("Unknown cookie consent service [{$key}].");
    }
}
