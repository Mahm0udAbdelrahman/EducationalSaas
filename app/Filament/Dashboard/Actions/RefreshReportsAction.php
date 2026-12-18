<?php

namespace App\Filament\Dashboard\Actions;

use App\Actions\Reports\ReportCache;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * Reports are kept for a few minutes; this recalculates them now, e.g. right after collecting money.
 */
class RefreshReportsAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'refreshReports';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('Refresh'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->tooltip(__('Reports are updated every :minutes minutes. Refresh to recalculate now.', ['minutes' => ReportCache::MINUTES]))
            ->action(fn (ReportCache $cache) => $cache->flush());
    }
}
