<?php

namespace App\Filament\Dashboard\Widgets;

use App\Enums\Permission;
use App\Models\Charge;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonInterface;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

class FinanceOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(Permission::ManageFinances);
    }

    protected function getStats(): array
    {
        $collected = fn (CarbonInterface $from): float => (float) Payment::query()->valid()->where('paid_at', '>=', $from)->sum('amount');

        return [
            Stat::make(__('Collected today'), $this->money($collected(today())))
                ->color('success'),
            Stat::make(__('Collected this month'), $this->money($collected(today()->startOfMonth())))
                ->color('success'),
            Stat::make(__('Still due from students'), $this->money((float) Charge::query()->whereNull('waived_at')->sum(DB::raw('amount - paid_amount'))))
                ->color('danger'),
        ];
    }

    private function money(float $amount): string
    {
        return Number::currency($amount, 'EGP', app()->getLocale());
    }
}
