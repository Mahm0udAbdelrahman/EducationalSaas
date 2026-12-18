<?php

namespace App\Filament\Dashboard\Actions;

use App\Actions\Finance\CollectPayment;
use App\Enums\PaymentMethod;
use App\Exceptions\InvalidPayment;
use App\Models\Charge;
use App\Models\Payment;
use App\Models\Student;
use Brick\Math\BigDecimal;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Receives money from a student. Shows what they owe, settles the chosen charges oldest first,
 * and offers the receipt for printing.
 */
class CollectPaymentAction extends Action
{
    /**
     * The student being paid for, or null to let the user search for one.
     */
    protected Student|Closure|null $student = null;

    public static function getDefaultName(): ?string
    {
        return 'collectPayment';
    }

    public function forStudent(Student|Closure|null $student): static
    {
        $this->student = $student;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('Collect payment'))
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->modalSubmitActionLabel(__('Collect'))
            ->authorize(fn (): bool => auth()->user()->can('create', Payment::class))
            ->fillForm(fn (): array => $this->defaultsFor($this->fixedStudent()))
            ->schema(fn (): array => [
                Select::make('student_id')
                    ->label(__('Student'))
                    ->helperText(__('Search by name, mobile number or student code.'))
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => Student::query()
                        ->whereHas('charges', fn (Builder $query) => $query->outstanding())
                        ->where(fn (Builder $query) => $query
                            ->whereLike('name', "%{$search}%")
                            ->orWhereLike('phone', "%{$search}%")
                            ->orWhereRelation('profile', 'code', $search))
                        ->limit(50)
                        ->pluck('name', 'id')
                        ->all())
                    ->getOptionLabelUsing(fn (int|string $value): ?string => Student::query()->find($value)?->name)
                    ->live()
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $this->fillFor($set, filled($state) ? Student::query()->find($state) : null))
                    ->required()
                    ->hidden(fn (): bool => $this->fixedStudent() !== null),
                CheckboxList::make('charge_ids')
                    ->label(__('Charges'))
                    ->options(fn (Get $get): array => $this->outstandingCharges($get)
                        ->mapWithKeys(fn (Charge $charge): array => [$charge->id => "{$charge->description} — {$charge->remaining()} ".__('EGP')])
                        ->all())
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set, ?array $state) => $set('amount', (string) $this->sumRemaining(
                        $this->outstandingCharges($get)->whereIn('id', array_map(intval(...), $state ?? [])),
                    )))
                    ->required()
                    ->visible(fn (Get $get): bool => $this->outstandingCharges($get)->isNotEmpty()),
                TextInput::make('amount')
                    ->label(__('Amount received'))
                    ->helperText(__('Collect less to record a partial payment.'))
                    ->numeric()
                    ->minValue(0.01)
                    ->suffix(__('EGP'))
                    ->required(),
                Select::make('method')
                    ->label(__('Payment method'))
                    ->options(PaymentMethod::class)
                    ->default(PaymentMethod::Cash)
                    ->required(),
                TextInput::make('notes')
                    ->label(__('Notes'))
                    ->maxLength(255),
            ])
            ->action(function (array $data, CollectPayment $collectPayment): void {
                $student = $this->fixedStudent() ?? Student::query()->findOrFail($data['student_id']);

                try {
                    $payment = $collectPayment->handle(
                        student: $student,
                        amount: (string) $data['amount'],
                        method: $data['method'] instanceof PaymentMethod ? $data['method'] : PaymentMethod::from($data['method']),
                        receivedBy: auth()->user(),
                        chargeIds: array_map(intval(...), $data['charge_ids'] ?? []) ?: null,
                        notes: $data['notes'] ?? null,
                    );
                } catch (InvalidPayment $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();

                    $this->halt();
                }

                Notification::make()
                    ->title(__('Receipt #:number saved.', ['number' => $payment->receipt_number]))
                    ->body(__(':amount EGP from :student.', ['amount' => $payment->amount, 'student' => $student->name]))
                    ->success()
                    ->actions([
                        Action::make('printReceipt')
                            ->label(__('Print receipt'))
                            ->url(route('tenant.receipts.print', $payment), shouldOpenInNewTab: true),
                    ])
                    ->persistent()
                    ->send();
            });
    }

    private function fixedStudent(): ?Student
    {
        return $this->evaluate($this->student);
    }

    /**
     * @return Collection<int, Charge>
     */
    private function outstandingCharges(Get $get): Collection
    {
        $student = $this->fixedStudent() ?? (filled($get('student_id')) ? Student::query()->find($get('student_id')) : null);

        return $student?->charges()->outstanding()->get() ?? new Collection;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultsFor(?Student $student): array
    {
        $charges = $student?->charges()->outstanding()->get() ?? new Collection;

        return [
            'charge_ids' => $charges->modelKeys(),
            'amount' => $charges->isEmpty() ? null : (string) $this->sumRemaining($charges),
            'method' => PaymentMethod::Cash,
        ];
    }

    private function fillFor(Set $set, ?Student $student): void
    {
        foreach ($this->defaultsFor($student) as $key => $value) {
            $set($key, $value);
        }
    }

    /**
     * @param  SupportCollection<int, Charge>  $charges
     */
    private function sumRemaining(SupportCollection $charges): BigDecimal
    {
        return $charges->reduce(fn (BigDecimal $total, Charge $charge) => $total->plus($charge->remaining()), BigDecimal::zero());
    }
}
