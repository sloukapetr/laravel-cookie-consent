<?php

namespace SloukaPetr\CookieConsent\Livewire;

use Livewire\Component;
use SloukaPetr\CookieConsent\CookieConsentManager;
use SloukaPetr\CookieConsent\Rendering\ConsentRenderer;

class CookieConsentBanner extends Component
{
    /**
     * @var array<string, bool>
     */
    public array $selected = [];

    public function mount(CookieConsentManager $consent): void
    {
        $current = $consent->current();

        foreach ($consent->categories() as $category) {
            $this->selected[$category->key] = $current?->isGranted($category->key) ?? $category->required;
        }
    }

    public function acceptAll(CookieConsentManager $consent, ConsentRenderer $renderer): void
    {
        $this->store($consent, $renderer, 'all', []);
    }

    public function rejectAll(CookieConsentManager $consent, ConsentRenderer $renderer): void
    {
        $this->store($consent, $renderer, 'necessary', []);
    }

    public function save(CookieConsentManager $consent, ConsentRenderer $renderer): void
    {
        $this->store($consent, $renderer, 'custom', $this->selected);
    }

    public function render(CookieConsentManager $consent, ConsentRenderer $renderer): mixed
    {
        $site = $consent->site();

        if ($site === null) {
            return view('cookie-consent::empty');
        }

        return view('cookie-consent::banner', $renderer->viewData($site, force: false, livewire: true));
    }

    /**
     * @param  array<string, bool>  $categories
     */
    private function store(CookieConsentManager $consent, ConsentRenderer $renderer, string $decision, array $categories): void
    {
        $previous = $consent->current();
        $stored = $consent->store($decision, $categories);

        $this->dispatch('cookie-consent-stored', state: $renderer->response($previous, $stored));
    }
}
