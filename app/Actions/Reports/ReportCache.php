<?php

namespace App\Actions\Reports;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Keeps heavy report results for a few minutes. Tenancy scopes the cache to the current
 * platform, so one center never sees another's numbers. Balances and receipts are never
 * cached here: only reports that scan months of data.
 */
class ReportCache
{
    public const int MINUTES = 5;

    private const string VERSION_KEY = 'reports:version';

    /**
     * @template TValue
     *
     * @param  array<array-key, mixed>  $parameters  Whatever makes the result differ, e.g. the date range.
     * @param  Closure(): TValue  $build
     * @return TValue
     */
    public function remember(string $report, array $parameters, Closure $build): mixed
    {
        $key = sprintf('reports:%s:%s:%s', $this->version(), $report, md5(serialize($parameters)));

        return Cache::remember($key, now()->addMinutes(self::MINUTES), $build);
    }

    /**
     * Makes every cached report stale at once, for a "refresh" button.
     */
    public function flush(): void
    {
        Cache::forever(self::VERSION_KEY, $this->version() + 1);
    }

    private function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
