<?php

use App\Actions\Attendance\CheckInStudent;
use App\Actions\Attendance\CloseSession;
use App\Actions\Finance\CollectPayment;
use App\Actions\Messaging\SendPaymentReminders;
use App\Enums\AttendanceStatus;
use App\Enums\GuardianMessageStatus;
use App\Enums\GuardianMessageType;
use App\Enums\PaymentMethod;
use App\Enums\Permission;
use App\Enums\Weekday;
use App\Filament\Dashboard\Pages\PlatformSettings;
use App\Filament\Dashboard\Resources\GuardianMessages\Pages\ManageGuardianMessages;
use App\Filament\Dashboard\Resources\Students\Pages\EditStudent;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\ClassSession;
use App\Models\GroupSchedule;
use App\Models\Guardian;
use App\Models\GuardianMessage;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    $this->tenant = enterTenant(['name' => 'سنتر المستقبل']);

    config(['services.whatsapp.phone_number_id' => '1001', 'services.whatsapp.access_token' => 'platform-token']);
    $this->whatsAppResponse = Http::response(['messages' => [['id' => 'wamid.OK']]]);
    Http::fake(['graph.facebook.com/*' => fn () => $this->whatsAppResponse]);

    $this->owner = User::factory()->owner()->create();
    $this->student = Student::factory()->withProfile()->create(['name' => 'أحمد سامي']);
    $this->father = Guardian::factory()->create(['phone' => '01011111111']);
    $this->mother = Guardian::factory()->create(['phone' => '01222222222']);
    $this->student->guardians()->attach([$this->father->id, $this->mother->id], ['relationship' => 'father']);
});

function enableAlerts(GuardianMessageType ...$types): void
{
    test()->tenant->update(['guardian_alerts' => array_map(fn (GuardianMessageType $type): string => $type->value, $types)]);
}

describe('attendance', function (): void {
    beforeEach(function (): void {
        $this->group = StudyGroup::factory()->create(['name' => 'فيزياء 3 ث']);
        $this->group->students()->attach($this->student, ['enrolled_at' => now()]);
    });

    it('tells both parents when the student misses a session', function (): void {
        $session = ClassSession::factory()->for($this->group)->create(['date' => '2026-12-12']);

        app(CloseSession::class)->handle($session, $this->owner);

        expect(GuardianMessage::query()->where('status', GuardianMessageStatus::Sent)->pluck('phone')->sort()->values()->all())
            ->toBe(['201011111111', '201222222222']);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://graph.facebook.com/v21.0/1001/messages'
            && $request->hasHeader('Authorization', 'Bearer platform-token')
            && $request['to'] === '201011111111'
            && $request['template']['name'] === 'student_absent'
            && $request['template']['language']['code'] === 'ar'
            && array_column($request['template']['components'][0]['parameters'], 'text') === ['أحمد سامي', 'فيزياء 3 ث', 'السبت 12 ديسمبر', 'سنتر المستقبل']);

        expect(GuardianMessage::query()->first()->body)->toBe("نحيطكم علمًا بأن الطالب أحمد سامي تغيّب عن حصة فيزياء 3 ث يوم السبت 12 ديسمبر.\nسنتر المستقبل");
    });

    it('does not message parents of students who attended or were excused', function (): void {
        $session = ClassSession::factory()->for($this->group)->create();
        Attendance::factory()->for($session)->for($this->student, 'student')->status(AttendanceStatus::Excused)->create();

        app(CloseSession::class)->handle($session, $this->owner);

        expect(GuardianMessage::query()->exists())->toBeFalse();
    });

    it('sends arrival messages only when turned on', function (bool $enabled, int $expected): void {
        if ($enabled) {
            enableAlerts(GuardianMessageType::StudentArrived, GuardianMessageType::StudentLate);
        }

        GroupSchedule::factory()->for($this->group)->create(['day_of_week' => Weekday::Saturday, 'starts_at' => '16:00', 'ends_at' => '18:00']);
        $this->travelTo(Carbon::parse('2026-12-12 16:40'));

        app(CheckInStudent::class)->handle($this->student->profile->code);

        expect(GuardianMessage::query()->where('type', GuardianMessageType::StudentLate)->count())->toBe($expected);
    })->with(['on' => [true, 2], 'off by default' => [false, 0]]);
});

it('confirms a payment to the parents with what is left', function (): void {
    Charge::factory()->for($this->student, 'student')->create(['amount' => 300]);

    app(CollectPayment::class)->handle($this->student, '100', PaymentMethod::Cash, $this->owner);

    expect(GuardianMessage::query()->where('type', GuardianMessageType::PaymentReceived)->first())
        ->parameters->toBe(['أحمد سامي', '100.00', '1', '200.00', 'سنتر المستقبل'])
        ->status->toBe(GuardianMessageStatus::Sent)
        ->provider_message_id->toBe('wamid.OK');
});

it('sends nothing while WhatsApp is not connected', function (): void {
    config(['services.whatsapp.access_token' => null]);
    Charge::factory()->for($this->student, 'student')->create(['amount' => 300]);

    app(CollectPayment::class)->handle($this->student, '100', PaymentMethod::Cash, $this->owner);

    expect(GuardianMessage::query()->exists())->toBeFalse();
    Http::assertNothingSent();
});

it('sends from the platform\'s own number when it has one, keeping the token encrypted', function (): void {
    $this->tenant->update(['whatsapp_phone_number_id' => '777']);
    $this->tenant->setWhatsAppAccessToken('own-token');
    $this->tenant->save();
    Charge::factory()->for($this->student, 'student')->create(['amount' => 300]);

    app(CollectPayment::class)->handle($this->student, '100', PaymentMethod::Cash, $this->owner);

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/777/messages') && $request->hasHeader('Authorization', 'Bearer own-token'));
    expect($this->tenant->refresh()->whatsapp_access_token)->not->toContain('own-token');
});

it('records why WhatsApp rejected a message, and keeps a temporary failure for a retry', function (int $status, GuardianMessageStatus $expected): void {
    $this->whatsAppResponse = Http::response(['error' => ['message' => 'Template name does not exist']], $status);
    Charge::factory()->for($this->student, 'student')->create(['amount' => 300]);

    app(CollectPayment::class)->handle($this->student, '100', PaymentMethod::Cash, $this->owner);

    expect(GuardianMessage::query()->first())
        ->status->toBe($expected)
        ->error->toBe('Template name does not exist');
})->with([
    'rejected' => [400, GuardianMessageStatus::Failed],
    'rate limited' => [429, GuardianMessageStatus::Pending],
]);

describe('payment reminders', function (): void {
    it('reminds parents of fees unpaid for longer than the interval, once per interval', function (): void {
        $this->tenant->update(['payment_reminder_days' => 7]);
        Charge::factory()->for($this->student, 'student')->create(['amount' => 300, 'created_at' => now()->subDays(8)]);
        Charge::factory()->for(Student::factory()->create(), 'student')->create(['amount' => 300, 'created_at' => now()->subDays(3)]);

        $first = app(SendPaymentReminders::class)->handle();
        $sameWeek = app(SendPaymentReminders::class)->handle();
        $this->travel(8)->days();
        $nextWeek = app(SendPaymentReminders::class)->handle();

        expect([$first, $sameWeek, $nextWeek])->toBe([2, 0, 2])
            ->and(GuardianMessage::query()->first()->body)->toBe("نذكّركم بأن على الطالب أحمد سامي مبلغ 300.00 ج.م مستحق الدفع.\nسنتر المستقبل");
    });

    it('sends no automatic reminders when the interval is zero', function (): void {
        $this->tenant->update(['payment_reminder_days' => 0]);
        Charge::factory()->for($this->student, 'student')->create(['amount' => 300, 'created_at' => now()->subMonth()]);

        expect(app(SendPaymentReminders::class)->handle())->toBe(0);
    });

    it('reminds the parents from the student page', function (): void {
        Charge::factory()->for($this->student, 'student')->create(['amount' => 300]);
        $this->actingAs($this->owner);

        livewire(EditStudent::class, ['record' => $this->student->getRouteKey()])
            ->callAction('remindGuardians')
            ->assertNotified('اتبعت التذكير لـ 2 من أولياء الأمور.');

        expect(GuardianMessage::query()->where('type', GuardianMessageType::PaymentReminder)->count())->toBe(2);
    });
});

it('saves the message settings and keeps the stored token when the field is left empty', function (): void {
    $this->actingAs($this->owner);
    $this->tenant->update(['whatsapp_phone_number_id' => '777']);
    $this->tenant->setWhatsAppAccessToken('own-token');
    $this->tenant->save();

    livewire(PlatformSettings::class)
        ->fillForm([
            'guardian_alerts' => [GuardianMessageType::StudentAbsent->value],
            'payment_reminder_days' => 14,
            'whatsapp_phone_number_id' => '888',
            'whatsapp_access_token' => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $tenant = $this->tenant->refresh();

    expect($tenant->enabledGuardianAlerts())->toBe([GuardianMessageType::StudentAbsent])
        ->and($tenant->paymentReminderDays())->toBe(14)
        ->and($tenant->whatsapp_phone_number_id)->toBe('888')
        ->and($tenant->whatsAppAccessToken())->toBe('own-token');
});

it('lets staff resend a failed message only', function (): void {
    $failed = GuardianMessage::factory()->failed()->create(['phone' => '201011111111']);
    $sent = GuardianMessage::factory()->create();
    $this->actingAs(User::factory()->assistant()->withPermissions(Permission::ManageStudents)->create());

    livewire(ManageGuardianMessages::class)
        ->assertActionHidden(TestAction::make('resend')->table($sent))
        ->callAction(TestAction::make('resend')->table($failed));

    expect($failed->refresh())->status->toBe(GuardianMessageStatus::Sent)->error->toBeNull();
});
