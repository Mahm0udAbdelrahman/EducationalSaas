<?php

namespace App\Filament\Dashboard\Pages;

use App\Actions\Finance\SummarizeRevenue;
use App\Actions\Reports\ReportCache;
use App\Enums\NavigationGroup;
use App\Enums\Permission;
use App\Filament\Dashboard\Actions\RefreshReportsAction;
use App\Models\Charge;
use App\Models\User;
use BackedEnum;
use Brick\Math\BigDecimal;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * How much was collected in a period and how it splits between the center and each teacher.
 *
 * @property-read Schema $form
 */
class RevenueReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Finance;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'revenue';

    /**
     * @var array{from: ?string, until: ?string}|null
     */
    public ?array $period = [];

    public static function getNavigationLabel(): string
    {
        return __('Revenue');
    }

    public function getTitle(): string
    {
        return __('Revenue');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(Permission::ManageFinances);
    }

    public function mount(): void
    {
        $this->form->fill([
            'from' => today()->startOfMonth()->toDateString(),
            'until' => today()->toDateString(),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            RefreshReportsAction::make(),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('period')
            ->columns(2)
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
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->schema([EmbeddedSchema::make('form')]),
                View::make('filament.dashboard.pages.revenue-totals')
                    ->viewData(fn (): array => ['totals' => $this->totals()]),
                Section::make(__('By teacher'))->schema([EmbeddedTable::make()]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->lines()
                ->map(fn (array $line): array => array_map(fn (mixed $value): string => (string) $value, $line))
                ->all())
            ->paginated(false)
            ->columns([
                TextColumn::make('teacher')->label(__('Teacher')),
                TextColumn::make('collected')->label(__('Collected'))->money('EGP'),
                TextColumn::make('center_share')->label(__('Center share'))->money('EGP'),
                TextColumn::make('teacher_share')->label(__('Teacher share'))->money('EGP'),
            ])
            ->emptyStateHeading(__('Nothing was collected in this period'));
    }

    /**
     * @return Collection<int, array{teacher: string, collected: BigDecimal, center_share: BigDecimal, teacher_share: BigDecimal}>
     */
    private function lines(): Collection
    {
        $from = Carbon::parse($this->period['from'] ?? today()->startOfMonth());
        $until = Carbon::parse($this->period['until'] ?? today());

        $until = $until->max($from);

        return once(fn () => app(ReportCache::class)->remember(
            'revenue',
            [$from->toDateString(), $until->toDateString()],
            fn () => app(SummarizeRevenue::class)->handle($from, $until),
        ));
    }

    /**
     * @return array<string, string>
     */
    private function totals(): array
    {
        $sum = fn (string $key): string => (string) $this->lines()->reduce(fn (BigDecimal $total, array $line) => $total->plus($line[$key]), BigDecimal::zero());

        return [
            __('Collected') => $sum('collected'),
            __('Center share') => $sum('center_share'),
            __('Teacher share') => $sum('teacher_share'),
            __('Still due from students') => (string) BigDecimal::of((string) (Charge::query()->whereNull('waived_at')->sum(DB::raw('amount - paid_amount')) ?: 0))->toScale(2),
        ];
    }
}
