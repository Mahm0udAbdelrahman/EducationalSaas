<?php

namespace App\Actions\Messaging;

use App\Enums\AttendanceStatus;
use App\Enums\GuardianMessageStatus;
use App\Enums\GuardianMessageType;
use App\Jobs\SendGuardianMessage;
use App\Models\Attendance;
use App\Models\ExamResult;
use App\Models\Guardian;
use App\Models\GuardianMessage;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Tenant;
use App\Services\Sms\SmsGateway;
use App\Services\WhatsApp\WhatsAppGateway;

/**
 * Tells a student's parents what happened, over WhatsApp or SMS, when the platform has that message turned on.
 * Each parent gets their own logged message, delivered in the background.
 */
class NotifyGuardians
{
    public function __construct(
        private readonly WhatsAppGateway $whatsApp,
        private readonly SmsGateway $sms,
    ) {}

    /**
     * @return int How many messages were queued.
     */
    public function checkedIn(Attendance $attendance): int
    {
        $type = $attendance->status === AttendanceStatus::Late ? GuardianMessageType::StudentLate : GuardianMessageType::StudentArrived;

        return $this->send($attendance->student, $type, [
            $attendance->student->name,
            $attendance->classSession->studyGroup->name,
            $attendance->checked_in_at->translatedFormat('g:i A'),
            $this->tenant()->name,
        ]);
    }

    public function absent(Attendance $attendance): int
    {
        return $this->send($attendance->student, GuardianMessageType::StudentAbsent, [
            $attendance->student->name,
            $attendance->classSession->studyGroup->name,
            $attendance->classSession->date->translatedFormat('l j F'),
            $this->tenant()->name,
        ]);
    }

    public function paymentReceived(Payment $payment): int
    {
        return $this->send($payment->student, GuardianMessageType::PaymentReceived, [
            $payment->student->name,
            (string) $payment->amount,
            (string) $payment->receipt_number,
            (string) $payment->student->balance(),
            $this->tenant()->name,
        ]);
    }

    public function paymentReminder(Student $student): int
    {
        $balance = $student->balance();

        if (! $balance->isPositive()) {
            return 0;
        }

        return $this->send($student, GuardianMessageType::PaymentReminder, [
            $student->name,
            (string) $balance,
            $this->tenant()->name,
        ]);
    }

    public function examResult(ExamResult $result, int $rank, int $rankedCount): int
    {
        return $this->send($result->student, GuardianMessageType::ExamResult, [
            $result->student->name,
            $result->exam->title,
            __(':score of :max', ['score' => (float) $result->score, 'max' => (float) $result->exam->max_score], 'ar'),
            __(':rank of :count', ['rank' => $rank, 'count' => $rankedCount], 'ar'),
            $this->tenant()->name,
        ]);
    }

    /**
     * @param  list<string>  $parameters
     */
    private function send(Student $student, GuardianMessageType $type, array $parameters): int
    {
        $tenant = $this->tenant();

        if (! $tenant->sendsGuardianAlert($type) || ! ($this->whatsApp->isAvailableFor($tenant) || $this->sms->isConfigured())) {
            return 0;
        }

        return $student->guardians()
            ->whereNotNull('phone')
            ->get()
            ->each(function (Guardian $guardian) use ($student, $type, $parameters): void {
                $message = GuardianMessage::query()->create([
                    'student_id' => $student->id,
                    'guardian_id' => $guardian->id,
                    'type' => $type,
                    'phone' => '2'.$guardian->phone,
                    'parameters' => $parameters,
                    'body' => $type->render($parameters),
                    'status' => GuardianMessageStatus::Pending,
                ]);

                SendGuardianMessage::dispatch($message)->afterCommit();
            })
            ->count();
    }

    private function tenant(): Tenant
    {
        /** @var Tenant */
        return tenancy()->tenant;
    }
}
