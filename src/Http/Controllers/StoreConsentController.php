<?php

namespace SloukaPetr\CookieConsent\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use SloukaPetr\CookieConsent\CookieConsentManager;
use SloukaPetr\CookieConsent\Rendering\ConsentRenderer;

class StoreConsentController
{
    public function __invoke(Request $request, CookieConsentManager $consent, ConsentRenderer $renderer): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:accept_all,reject_all,save'],
            'categories' => ['sometimes', 'array'],
        ]);

        $decision = match ($data['action']) {
            'accept_all' => 'all',
            'reject_all' => 'necessary',
            default => 'custom',
        };

        $previous = $consent->current();
        $stored = $consent->store($decision, $this->selected($data['categories'] ?? []));

        if ($request->expectsJson()) {
            return response()->json($renderer->response($previous, $stored));
        }

        return back();
    }

    /**
     * @param  array<mixed, mixed>  $categories
     * @return array<string, bool>
     */
    private function selected(array $categories): array
    {
        $selected = [];

        foreach ($categories as $key => $value) {
            if (is_string($key)) {
                $selected[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $selected;
    }
}
