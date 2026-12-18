<?php

namespace App\Filament\Dashboard\Pages;

use App\Actions\Attendance\CheckInStudent;
use App\Actions\Attendance\OpenSessionsForDate;
use App\Enums\NavigationGroup;
use App\Enums\Permission;
use App\Filament\Dashboard\Resources\ClassSessions\ClassSessionResource;
use App\Filament\Dashboard\Resources\ClassSessions\Tables\ClassSessionsTable;
use App\Models\ClassSession;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use UnitEnum;

/**
 * The door screen: scan a card (or type a code or mobile number) and the student is checked in
 * to whichever of their sessions is running now.
 *
 * @property-read Schema $form
 */
class CheckIn extends Page implements HasTable
{
    use InteractsWithTable;

    /**
     * How many recent check-ins stay on screen.
     */
    private const int RECENT_LIMIT = 8;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Attendance;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'check-in';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @var list<array{name: ?string, code: ?string, message: string, warning: ?string, color: string, time: string}>
     */
    public array $recentCheckIns = [];

    public static function getNavigationLabel(): string
    {
        return __('Check in');
    }

    public function getTitle(): string
    {
        return __('Check in');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(Permission::TakeAttendance);
    }

    public function mount(OpenSessionsForDate $openSessionsForDate): void
    {
        $openSessionsForDate->handle(today());

        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                TextInput::make('code')
                    ->label(__('Student code or mobile number'))
                    ->helperText(__('Scan the student card, or type the code and press Enter.'))
                    ->autofocus()
                    ->autocomplete(false)
                    ->extraInputAttributes(['inputmode' => 'numeric', 'dir' => 'ltr'])
                    ->required()
                    ->maxLength(20),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('checkIn')
                    ->footer([
                        Actions::make([
                            Action::make('checkIn')
                                ->label(__('Check in'))
                                ->submit('checkIn'),
                        ]),
                    ]),
                View::make('filament.dashboard.pages.check-in-results')
                    ->viewData(fn (): array => ['checkIns' => $this->recentCheckIns]),
                Section::make(__('Today\'s sessions'))
                    ->schema([EmbeddedTable::make()]),
            ]);
    }

    public function checkIn(CheckInStudent $checkInStudent): void
    {
        $result = $checkInStudent->handle($this->form->getState()['code'], auth()->user());

        array_unshift($this->recentCheckIns, [
            'name' => $result->student?->name,
            'code' => $result->student?->profile?->code,
            'message' => $result->message(),
            'warning' => $result->balanceWarning(),
            'color' => $result->outcome->getColor(),
            'time' => now()->format('g:i A'),
        ]);

        $this->recentCheckIns = array_slice($this->recentCheckIns, 0, self::RECENT_LIMIT);

        $this->form->fill();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => ClassSessionsTable::withAttendanceSummary(
                ClassSessionResource::getEloquentQuery()->onDate(today()),
            ))
            ->defaultSort('starts_at')
            ->paginated(false)
            ->columns(array_values(array_filter(
                ClassSessionsTable::columns(),
                fn ($column): bool => $column->getName() !== 'date',
            )))
            ->recordUrl(fn (ClassSession $record): ?string => auth()->user()->can('update', $record)
                ? ClassSessionResource::getUrl('attendance', ['record' => $record])
                : null)
            ->emptyStateHeading(__('No sessions today'));
    }
}
