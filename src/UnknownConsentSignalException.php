<?php

namespace SloukaPetr\CookieConsent;

use InvalidArgumentException;

class UnknownConsentSignalException extends InvalidArgumentException
{
    public static function forCategory(string $signal, string $category): self
    {
        return new self("Unknown consent signal [{$signal}] on category [{$category}].");
    }
}
