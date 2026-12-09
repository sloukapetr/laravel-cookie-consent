<?php

namespace SloukaPetr\CookieConsent;

class ConsentSignals
{
    /**
     * @var list<string>
     */
    public const KNOWN = [
        'ad_storage',
        'ad_user_data',
        'ad_personalization',
        'analytics_storage',
        'functionality_storage',
        'personalization_storage',
        'security_storage',
    ];

    /**
     * @param  list<string>  $granted
     * @return array<string, 'denied'|'granted'>
     */
    public static function fromCategories(array $granted): array
    {
        $categories = app(CategoryRegistry::class)->all();
        $granted = array_values(array_unique([
            ...$granted,
            ...array_map(
                fn (Category $category): string => $category->key,
                array_filter($categories, fn (Category $category): bool => $category->required),
            ),
        ]));

        $accepted = [];

        foreach ($categories as $category) {
            if (! in_array($category->key, $granted, true)) {
                continue;
            }

            foreach ($category->signals as $signal) {
                $accepted[$signal] = true;
            }
        }

        $signals = [];

        foreach (self::KNOWN as $signal) {
            $signals[$signal] = isset($accepted[$signal]) ? 'granted' : 'denied';
        }

        return $signals;
    }
}
