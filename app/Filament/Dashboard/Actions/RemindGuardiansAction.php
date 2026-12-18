<?php

namespace App\Filament\Dashboard\Actions;

use App\Actions\Messaging\NotifyGuardians;
use App\Models\Charge;
use App\Models\Student;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Sends the parents a WhatsApp reminder of what the student owes, right now.
 */
class RemindGuardiansAction extends Action
{
    protected Student|Closure|null $student = null;

    public static function getDefaultName(): ?string
    {
        return 'remindGuardians';
    }

    public function forStudent(Student|Closure $student): static
    {
        $this->student = $student;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('Remind parents'))
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->color('warning')
            ->requiresConfirmation()
            ->modalDescription(__('The parents get a WhatsApp message with the amount the student owes.'))
            ->authorize(fn (): bool => auth()->user()->can('viewAny', Charge::class))
            ->visible(fn (): bool => $this->student()->balance()->isPositive())
            ->action(function (NotifyGuardians $notifyGuardians): void {
                $queued = $notifyGuardians->paymentReminder($this->student());

                $queued > 0
                    ? Notification::make()->title(trans_choice('{1} Reminder sent to one parent.|[2,*] Reminder sent to :count parents.', $queued))->success()->send()
                    : Notification::make()
                        ->title(__('No reminder was sent'))
                        ->body(__('The student has no parent with a mobile number, or payment reminders are turned off in the platform settings.'))
                        ->warning()
                        ->send();
            });
    }

    private function student(): Student
    {
        return $this->evaluate($this->student);
    }
}
