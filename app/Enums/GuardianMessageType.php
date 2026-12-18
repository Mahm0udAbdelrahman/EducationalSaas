<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * The WhatsApp messages sent to parents. Each one is a message template that has to be
 * approved in Meta's WhatsApp Manager under the same name, in Arabic, with the body below.
 * The login code is an "Authentication" template with a copy-code button; the rest are "Utility".
 */
enum GuardianMessageType: string implements HasColor, HasLabel
{
    case StudentArrived = 'student_arrived';
    case StudentLate = 'student_late';
    case StudentAbsent = 'student_absent';
    case PaymentReminder = 'payment_reminder';
    case PaymentReceived = 'payment_received';
    case ExamResult = 'exam_result';
    case LoginCode = 'login_code';

    /**
     * The messages a platform can turn on or off. The portal login code is always sent, and never logged.
     *
     * @return list<self>
     */
    public static function alerts(): array
    {
        return array_values(array_filter(self::cases(), fn (self $type): bool => $type !== self::LoginCode));
    }

    /**
     * @return array<string, string>
     */
    public static function alertOptions(): array
    {
        return collect(self::alerts())->mapWithKeys(fn (self $type): array => [$type->value => $type->getLabel()])->all();
    }

    /**
     * Sent unless the platform turns them off.
     *
     * @return list<self>
     */
    public static function enabledByDefault(): array
    {
        return [self::StudentAbsent, self::PaymentReminder, self::PaymentReceived, self::ExamResult];
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::StudentArrived => __('Student arrived'),
            self::StudentLate => __('Student arrived late'),
            self::StudentAbsent => __('Student was absent'),
            self::PaymentReminder => __('Payment reminder'),
            self::PaymentReceived => __('Payment received'),
            self::ExamResult => __('Exam result'),
            self::LoginCode => __('Portal login code'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::StudentArrived, self::PaymentReceived => 'success',
            self::StudentLate, self::PaymentReminder => 'warning',
            self::ExamResult => 'info',
            self::LoginCode => 'gray',
            self::StudentAbsent => 'danger',
        };
    }

    /**
     * The approved template body. It stays in Arabic whatever the dashboard language,
     * because it must match the template registered with Meta word for word.
     */
    public function templateBody(): string
    {
        return match ($this) {
            self::StudentArrived => "وصل الطالب {{1}} إلى حصة {{2}} الساعة {{3}}.\n{{4}}",
            self::StudentLate => "وصل الطالب {{1}} متأخرًا إلى حصة {{2}} الساعة {{3}}.\n{{4}}",
            self::StudentAbsent => "نحيطكم علمًا بأن الطالب {{1}} تغيّب عن حصة {{2}} يوم {{3}}.\n{{4}}",
            self::PaymentReminder => "نذكّركم بأن على الطالب {{1}} مبلغ {{2}} ج.م مستحق الدفع.\n{{3}}",
            self::PaymentReceived => "تم استلام {{2}} ج.م من الطالب {{1}} بإيصال رقم {{3}}. المتبقي عليه: {{4}} ج.م.\n{{5}}",
            self::ExamResult => "حصل الطالب {{1}} على {{3}} في {{2}}، وترتيبه {{4}}.\n{{5}}",
            self::LoginCode => '{{1}} هو رمز التحقق الخاص بك. لا تشارك هذا الرمز مع أحد.',
        };
    }

    /**
     * @param  list<string>  $parameters
     */
    public function render(array $parameters): string
    {
        return preg_replace_callback(
            '/\{\{(\d+)\}\}/',
            fn (array $match): string => $parameters[(int) $match[1] - 1] ?? '',
            $this->templateBody(),
        );
    }
}
