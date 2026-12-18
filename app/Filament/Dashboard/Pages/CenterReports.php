<?php

namespace App\Filament\Dashboard\Pages;

use App\Actions\Reports\BuildCenterReport;
use App\Actions\Reports\ReportCache;
use App\Enums\NavigationGroup;
use App\Filament\Dashboard\Actions\RefreshReportsAction;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use UnitEnum;

/**
 * The owner's overview: attendance per group, frequent absentees, monthly collection and top debtors.
 *
 * @property-read Schema $form
 */
class CenterReports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Administration;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'reports';

    private const int MONTHS_OF_COLLECTION = 12;

    private const int DEBTORS_SHOWN = 20;

    /**
     * @var array{from: ?string, until: ?string, minimum_absences: int|string|null}|null
     */
    public ?array $filters = [];

    public static function getNavigationLabel(): string
    {
        return __('Reports');
    }

    public function getTitle(): string
    {
        return __('Center reports');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isOwner();
    }

    public function mount(): void
    {
        $this->form->fill([
            'from' => today()->startOfMonth()->toDateString(),
            'until' => today()->toDateString(),
            'minimum_absences' => 3,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('filters')
            ->columns(3)
            ->components([
                DatePicker::make('from')
                    ->label(__('From'))
                    ->live()
                    ->required(),
                DatePicker::make('until')
                    ->label(__('To'))
                    ->live()
                    ->afterOrEqual('from')
                    ->required(),
                TextInput::make('minimum_absences')
                    ->label(__('Flag students absent at least'))
                    ->integer()
                    ->minValue(1)
                    ->suffix(__('times'))
                    ->live(debounce: 500)
                    ->required(),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->schema([EmbeddedSchema::make('form')]),
                View::make('filament.dashboard.pages.center-reports')
                    ->viewData(fn (BuildCenterReport $report, ReportCache $cache): array => $this->reportData($report, $cache)),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function reportData(BuildCenterReport $report, ReportCache $cache): array
    {
        $from = Carbon::parse($this->filters['from'] ?? today()->startOfMonth());
        $until = Carbon::parse($this->filters['until'] ?? today())->max($from);
        $minimumAbsences = max(1, (int) ($this->filters['minimum_absences'] ?? 3));
        $period = [$from->toDateString(), $until->toDateString()];

        return [
            'groupAttendance' => $cache->remember('group-attendance', $period, fn () => $report->groupAttendance($from, $until)),
            'absentees' => $cache->remember('frequent-absentees', [...$period, $minimumAbsences], fn () => $report->frequentAbsentees($from, $until, $minimumAbsences)),
            'collection' => $cache->remember('monthly-collection', [today()->toDateString()], fn () => $report->monthlyCollection(self::MONTHS_OF_COLLECTION)),
            'debtors' => $report->topDebtors(self::DEBTORS_SHOWN),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            RefreshReportsAction::make(),
        ];
    }
}
