<?php

namespace App\Filament\Admin\Actions;

use App\Actions\Subscriptions\RecordSubscriptionPayment;
use App\Enums\PaymentMethod;
use App\Models\Admin;
use App\Models\Plan;
use App\Models\Tenant;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

/**
 * Records money a center or teacher paid (cash, Vodafone Cash, InstaPay...) and extends their subscription.
 */
class RecordSubscriptionPaymentAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'recordSubscriptionPayment';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('Record payment'))
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->modalHeading(fn (Tenant $record): string => __('Subscription payment — :name', ['name' => $record->name]))
            ->fillForm(fn (Tenant $record): array => [
                'plan_id' => $record->plan_id ?? Plan::query()->active()->value('id'),
                'months' => 1,
                'amount' => $record->plan?->monthly_price ?? Plan::query()->active()->value('monthly_price'),
                'method' => PaymentMethod::VodafoneCash,
            ])
            ->schema([
                Select::make('plan_id')
                    ->label(__('Plan'))
                    ->options(fn (): array => Plan::query()->orderBy('sort_order')->pluck('name', 'id')->all())
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set) => $this->suggestAmount($get, $set)),
                TextInput::make('months')
                    ->label(__('Months'))
                    ->integer()
                    ->minValue(1)
                    ->maxValue(24)
                    ->required()
                    ->live(debounce: 500)
                    ->afterStateUpdated(fn (Get $get, Set $set) => $this->suggestAmount($get, $set)),
                TextInput::make('amount')
                    ->label(__('Amount'))
                    ->numeric()
                    ->minValue(0)
                    ->suffix(__('EGP'))
                    ->required(),
                Select::make('method')
                    ->label(__('Payment method'))
                    ->options(PaymentMethod::class)
                    ->required(),
                TextInput::make('reference')
                    ->label(__('Transaction reference'))
                    ->maxLength(255),
                Textarea::make('notes')
                    ->label(__('Notes'))
                    ->rows(2),
            ])
            ->action(function (array $data, Tenant $record, RecordSubscriptionPayment $recordPayment): void {
                $payment = $recordPayment->handle(
                    tenant: $record,
                    plan: Plan::query()->findOrFail($data['plan_id']),
                    months: (int) $data['months'],
                    amount: (string) $data['amount'],
                    method: $data['method'] instanceof PaymentMethod ? $data['method'] : PaymentMethod::from($data['method']),
                    reference: $data['reference'] ?? null,
                    recordedBy: auth()->user() instanceof Admin ? auth()->user() : null,
                    notes: $data['notes'] ?? null,
                );

                $this->successNotificationTitle(__('Payment recorded. Subscribed until :date.', ['date' => $payment->covers_until->translatedFormat('j F Y')]));
                $this->success();
            });
    }

    private function suggestAmount(Get $get, Set $set): void
    {
        $price = Plan::query()->whereKey($get('plan_id'))->value('monthly_price');

        if ($price !== null) {
            $set('amount', (string) ((float) $price * max(1, (int) $get('months'))));
        }
    }
}
