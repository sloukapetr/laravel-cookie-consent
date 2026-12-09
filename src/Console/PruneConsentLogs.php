<?php

namespace SloukaPetr\CookieConsent\Console;

use Illuminate\Console\Command;
use SloukaPetr\CookieConsent\Models\ConsentLog;

class PruneConsentLogs extends Command
{
    protected $signature = 'cookie-consent:prune';

    protected $description = 'Delete cookie consent logs older than the configured retention';

    public function handle(): int
    {
        $days = max(0, (int) config('cookie-consent.log.retention_days', 365));
        $deleted = ConsentLog::query()
            ->where('created_at', '<', now()->subDays($days))
            ->delete();

        $this->info('Deleted '.$deleted.' cookie consent logs.');

        return self::SUCCESS;
    }
}
