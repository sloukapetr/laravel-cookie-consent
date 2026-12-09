<?php

namespace SloukaPetr\CookieConsent\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ConsentLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'categories' => 'array',
            'version' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function getTable(): string
    {
        $table = config('cookie-consent.log.table');

        return is_string($table) && $table !== '' ? $table : parent::getTable();
    }

    public function getConnectionName(): ?string
    {
        $connection = config('cookie-consent.log.connection');

        return is_string($connection) && $connection !== '' ? $connection : parent::getConnectionName();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForSite(Builder $query, string $site): Builder
    {
        return $query->where('site', $site);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeConsentId(Builder $query, string $consentId): Builder
    {
        return $query->where('consent_id', $consentId);
    }
}
