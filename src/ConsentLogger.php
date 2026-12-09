<?php

namespace SloukaPetr\CookieConsent;

use Illuminate\Support\Facades\Log;
use SloukaPetr\CookieConsent\Models\ConsentLog;
use Throwable;

class ConsentLogger
{
    public function write(?Consent $previous, Consent $consent, Site $site): void
    {
        if (! config('cookie-consent.log.enabled')) {
            return;
        }

        try {
            $request = request();
            $userAgent = null;

            if (config('cookie-consent.log.user_agent')) {
                $header = $request->userAgent();
                $userAgent = is_string($header) ? mb_substr($header, 0, 255) : null;
            }

            $userId = null;

            if (config('cookie-consent.log.user_id') && auth()->check()) {
                $userId = (string) auth()->id();
            }

            ConsentLog::query()->create([
                'consent_id' => $consent->id,
                'site' => $site->key,
                'version' => $consent->version,
                'decision' => $this->decision($previous, $consent),
                'categories' => $consent->categories,
                'ip' => IpAddress::forLog($request->ip(), (string) config('cookie-consent.log.ip', 'anonymized')),
                'user_agent' => $userAgent,
                'user_id' => $userId,
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('Cookie consent log failed: '.$exception->getMessage());
        }
    }

    private function decision(?Consent $previous, Consent $consent): string
    {
        if ($previous === null) {
            return $consent->decision;
        }

        foreach ($consent->categories as $key => $granted) {
            if ($previous->isGranted($key) && ! $granted) {
                return 'withdraw';
            }
        }

        return $consent->decision;
    }
}
