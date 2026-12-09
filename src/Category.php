<?php

namespace SloukaPetr\CookieConsent;

readonly class Category
{
    /**
     * @param  list<string>  $signals
     */
    public function __construct(
        public string $key,
        public bool $required,
        public array $signals,
        public string $title,
        public string $description,
    ) {}
}
