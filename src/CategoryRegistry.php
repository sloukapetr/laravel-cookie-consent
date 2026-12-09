<?php

namespace SloukaPetr\CookieConsent;

use Illuminate\Contracts\Config\Repository;

class CategoryRegistry
{
    public function __construct(private Repository $config) {}

    /**
     * @return list<Category>
     */
    public function all(): array
    {
        $categories = [];

        foreach ((array) $this->config->get('cookie-consent.categories', []) as $key => $definition) {
            $categories[] = $this->make((string) $key, (array) $definition);
        }

        return $categories;
    }

    /**
     * Categories the banner may show for this site, in config order.
     *
     * @return list<Category>
     */
    public function forSite(Site $site): array
    {
        $allowed = $site->categories;
        $categories = $this->all();

        if ($allowed !== []) {
            $categories = array_values(array_filter(
                $categories,
                fn (Category $category): bool => in_array($category->key, $allowed, true),
            ));
        }

        if ($this->config->get('cookie-consent.banner.show_empty_categories')) {
            return $categories;
        }

        return array_values(array_filter(
            $categories,
            fn (Category $category): bool => $category->required || $this->siteUses($site, $category->key),
        ));
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function make(string $key, array $definition): Category
    {
        $signals = [];

        foreach ((array) ($definition['signals'] ?? []) as $signal) {
            if (! is_string($signal) || ! in_array($signal, ConsentSignals::KNOWN, true)) {
                throw UnknownConsentSignalException::forCategory((string) $signal, $key);
            }

            $signals[] = $signal;
        }

        return new Category(
            key: $key,
            required: (bool) ($definition['required'] ?? false),
            signals: array_values(array_unique($signals)),
            title: (string) trans("cookie-consent::categories.{$key}.title"),
            description: (string) trans("cookie-consent::categories.{$key}.description"),
        );
    }

    private function siteUses(Site $site, string $category): bool
    {
        foreach (app(Services\ServiceCatalog::class)->forSite($site) as $service) {
            if ($service->category() === $category || $service->category() === null) {
                return true;
            }
        }

        return false;
    }
}
