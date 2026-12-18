<?php

namespace App\Filament\Dashboard\Pages;

use App\Data\WhatsAppCredentials;
use App\Enums\GuardianMessageType;
use App\Enums\NavigationGroup;
use App\Enums\Permission;
use App\Models\Tenant;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/**
 * Lets the tenant brand its own platform: display name, logo and primary color.
 *
 * @property-read Schema $form
 */
class PlatformSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Administration;

    protected static ?int $navigationSort = 100;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('Platform settings');
    }

    public function getTitle(): string
    {
        return __('Platform settings');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(Permission::ManageSettings);
    }

    public function mount(): void
    {
        $tenant = $this->tenant();

        $this->form->fill([
            'name' => $tenant->name,
            'logo_path' => $tenant->logo_path,
            'primary_color' => $tenant->primary_color,
            'late_after_minutes' => $tenant->lateAfterMinutes(),
            'guardian_alerts' => array_map(fn (GuardianMessageType $type): string => $type->value, $tenant->enabledGuardianAlerts()),
            'payment_reminder_days' => $tenant->paymentReminderDays(),
            'whatsapp_phone_number_id' => $tenant->whatsapp_phone_number_id,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('Branding'))
                    ->description(__('How your platform looks to your staff, students and parents.'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Platform name'))
                            ->required()
                            ->maxLength(255),
                        ColorPicker::make('primary_color')
                            ->label(__('Primary color'))
                            ->hex()
                            ->regex('/^#[0-9a-fA-F]{6}$/'),
                        FileUpload::make('logo_path')
                            ->label(__('Logo'))
                            ->image()
                            ->disk('branding')
                            ->directory($this->tenant()->getTenantKey())
                            ->visibility('public')
                            ->maxSize(2048)
                            ->columnSpanFull(),
                    ]),
                Section::make(__('Attendance'))
                    ->schema([
                        TextInput::make('late_after_minutes')
                            ->label(__('Late after'))
                            ->helperText(__('A student who checks in later than this after the session starts is marked late.'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(120)
                            ->suffix(__('minutes'))
                            ->required(),
                    ]),
                Section::make(__('WhatsApp messages to parents'))
                    ->description(fn (): string => $this->whatsAppStatus())
                    ->columns(2)
                    ->schema([
                        CheckboxList::make('guardian_alerts')
                            ->label(__('Send a message when'))
                            ->options(GuardianMessageType::alertOptions())
                            ->columns(2)
                            ->columnSpanFull(),
                        TextInput::make('payment_reminder_days')
                            ->label(__('Remind parents of unpaid fees every'))
                            ->helperText(__('A reminder goes out when a fee has been unpaid this long, and again after the same interval. 0 turns automatic reminders off.'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(60)
                            ->suffix(__('days'))
                            ->required(),
                        Fieldset::make(__('Your own WhatsApp Business number'))
                            ->columnSpanFull()
                            ->schema([
                                Text::make(__('Optional. Connect your own number so parents receive messages from your center\'s name. Each message type must be approved in Meta\'s WhatsApp Manager as a template with the same name, in Arabic.'))
                                    ->columnSpanFull(),
                                TextInput::make('whatsapp_phone_number_id')
                                    ->label(__('Phone number ID'))
                                    ->maxLength(64)
                                    ->regex('/^\d+$/'),
                                TextInput::make('whatsapp_access_token')
                                    ->label(__('Access token'))
                                    ->password()
                                    ->revealable()
                                    ->placeholder(fn (): ?string => filled($this->tenant()->whatsapp_access_token) ? __('Saved — leave empty to keep it') : null)
                                    ->maxLength(1024),
                                Section::make(__('Templates to approve in WhatsApp Manager'))
                                    ->collapsed()
                                    ->compact()
                                    ->columnSpanFull()
                                    ->schema(array_map(
                                        fn (GuardianMessageType $type): Text => Text::make(fn (): string => "{$type->value}: ".str_replace("\n", ' / ', $type->templateBody()))->copyable(),
                                        GuardianMessageType::cases(),
                                    )),
                            ]),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label(__('Save'))
                                ->submit('save'),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $tenant = $this->tenant();
        $data = $this->form->getState();

        $previousLogo = $tenant->logo_path;

        $tenant->update([
            'name' => $data['name'],
            'logo_path' => $data['logo_path'],
            'primary_color' => $data['primary_color'],
            'late_after_minutes' => (int) $data['late_after_minutes'],
            'guardian_alerts' => array_values($data['guardian_alerts'] ?? []),
            'payment_reminder_days' => (int) $data['payment_reminder_days'],
            'whatsapp_phone_number_id' => filled($data['whatsapp_phone_number_id']) ? $data['whatsapp_phone_number_id'] : null,
        ]);

        if (blank($tenant->whatsapp_phone_number_id)) {
            $tenant->setWhatsAppAccessToken(null);
            $tenant->save();
        } elseif (filled($data['whatsapp_access_token'] ?? null)) {
            $tenant->setWhatsAppAccessToken($data['whatsapp_access_token']);
            $tenant->save();
        }

        if ($previousLogo !== null && $previousLogo !== $tenant->logo_path) {
            Storage::disk('branding')->delete($previousLogo);
        }

        Notification::make()
            ->title(__('Settings saved'))
            ->success()
            ->send();

        $this->redirect(static::getUrl());
    }

    private function whatsAppStatus(): string
    {
        $tenant = $this->tenant();

        return match (true) {
            config('services.whatsapp.driver') === 'log' => __('Development mode: messages are written to the log instead of being sent.'),
            WhatsAppCredentials::forTenant($tenant)?->isTenantOwn === true => __('Messages are sent from your own WhatsApp Business number.'),
            WhatsAppCredentials::forTenant($tenant) !== null => __('Messages are sent from the platform\'s WhatsApp number.'),
            default => __('WhatsApp is not connected, so no messages are sent.'),
        };
    }

    private function tenant(): Tenant
    {
        /** @var Tenant */
        return tenancy()->tenant;
    }
}
