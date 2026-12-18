<?php

use App\Actions\Finance\CollectPayment;
use App\Actions\Finance\GenerateMonthlyCharges;
use App\Actions\Finance\SummarizeRevenue;
use App\Actions\Finance\VoidPayment;
use App\Actions\Finance\WaiveCharge;
use App\Enums\AttendanceStatus;
use App\Enums\BillingCycle;
use App\Enums\PaymentMethod;
use App\Exceptions\InvalidPayment;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\ClassSession;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    enterTenant();

    $this->cashier = User::factory()->owner()->create();
    $this->student = Student::factory()->withProfile()->create();
});

function pay(string $amount, ?array $chargeIds = null, ?Student $student = null): Payment
{
    return app(CollectPayment::class)->handle($student ?? test()->student, $amount, PaymentMethod::Cash, test()->cashier, $chargeIds);
}

describe('monthly fees', function (): void {
    it('bills each enrolled student once a month, after their discount', function (): void {
        $group = StudyGroup::factory()->create(['name' => 'Physics', 'price' => 250, 'center_share_percentage' => 30]);
        $group->students()->attach($this->student, ['enrolled_at' => '2026-11-20', 'discount_percentage' => 33]);

        $created = app(GenerateMonthlyCharges::class)->handle(Carbon::parse('2026-12-15'));
        $again = app(GenerateMonthlyCharges::class)->handle(Carbon::parse('2026-12-01'));

        expect([$created, $again])->toBe([1, 0])
            ->and(Charge::query()->sole())
            ->amount->toBe('167.50')
            ->period->toDateString()->toBe('2026-12-01')
            ->center_share_percentage->toBe(30)
            ->description->toBe('Physics — ديسمبر 2026');
    });

    it('skips exempt students, later enrollments, inactive and per-session groups', function (): void {
        $exempt = StudyGroup::factory()->create();
        $exempt->students()->attach($this->student, ['enrolled_at' => '2026-12-01', 'discount_percentage' => 100]);
        $later = StudyGroup::factory()->create();
        $later->students()->attach($this->student, ['enrolled_at' => '2027-01-03']);
        StudyGroup::factory()->create(['is_active' => false])->students()->attach($this->student, ['enrolled_at' => '2026-12-01']);
        StudyGroup::factory()->create(['billing_cycle' => BillingCycle::PerSession])->students()->attach($this->student, ['enrolled_at' => '2026-12-01']);

        expect(app(GenerateMonthlyCharges::class)->handle(Carbon::parse('2026-12-01')))->toBe(0);
    });

    it('bills every active platform from the scheduled command', function (): void {
        StudyGroup::factory()->create()->students()->attach($this->student, ['enrolled_at' => '2026-12-01']);

        $this->artisan('finance:generate-monthly-charges', ['--month' => '2026-12'])->assertSuccessful();

        tenancy()->initialize('mostkbal');

        expect(Charge::query()->sole()->period->toDateString())->toBe('2026-12-01');
    });
});

describe('per-session fees', function (): void {
    beforeEach(function (): void {
        $this->group = StudyGroup::factory()->create(['billing_cycle' => BillingCycle::PerSession, 'price' => 80]);
        $this->group->students()->attach($this->student, ['enrolled_at' => now(), 'discount_percentage' => 50]);
        $this->session = ClassSession::factory()->for($this->group)->create();
    });

    it('bills a session the student attended', function (): void {
        Attendance::factory()->for($this->session)->for($this->student, 'student')->create();

        expect(Charge::query()->sole())->amount->toBe('40.00')->class_session_id->toBe($this->session->id);
    });

    it('does not bill an absence', function (): void {
        Attendance::factory()->for($this->session)->for($this->student, 'student')->status(AttendanceStatus::Absent)->create();

        expect(Charge::query()->exists())->toBeFalse();
    });

    it('removes the fee when attendance turns into an absence, unless it was paid', function (bool $paid): void {
        $attendance = Attendance::factory()->for($this->session)->for($this->student, 'student')->create();

        if ($paid) {
            pay('40');
        }

        $attendance->update(['status' => AttendanceStatus::Absent]);

        expect(Charge::query()->exists())->toBe($paid);
    })->with(['unpaid' => false, 'paid' => true]);
});

describe('collecting payments', function (): void {
    beforeEach(function (): void {
        $this->november = Charge::factory()->for($this->student, 'student')->forMonth('2026-11-01')->create(['amount' => 300]);
        $this->december = Charge::factory()->for($this->student, 'student')->forMonth('2026-12-01')->create(['amount' => 300]);
    });

    it('settles the oldest charges first and numbers receipts in order', function (): void {
        $first = pay('450');
        $second = pay('150');

        expect([$first->receipt_number, $second->receipt_number])->toBe([1, 2])
            ->and($this->november->refresh()->paid_amount)->toBe('300.00')
            ->and($this->december->refresh()->paid_amount)->toBe('300.00')
            ->and($first->allocations()->pluck('amount')->all())->toBe(['300.00', '150.00'])
            ->and((string) $this->student->balance())->toBe('0.00');
    });

    it('settles only the chosen charges', function (): void {
        pay('300', [$this->december->id]);

        expect($this->november->refresh()->paid_amount)->toBe('0.00')
            ->and($this->december->refresh()->paid_amount)->toBe('300.00');
    });

    it('ignores charges of other students', function (): void {
        $otherCharge = Charge::factory()->create(['amount' => 500]);

        expect(fn () => pay('500', [$otherCharge->id]))->toThrow(InvalidPayment::class, 'مفيش حاجة متبقية على المستحقات اللي اخترتها.');

        expect($otherCharge->refresh()->paid_amount)->toBe('0.00');
    });

    it('refuses more than is due, or nothing', function (string $amount, string $message): void {
        expect(fn () => pay($amount))->toThrow(InvalidPayment::class, $message);
    })->with([
        'more than due' => ['600.01', 'المبلغ أكبر من المتبقي (600.00 ج.م).'],
        'zero' => ['0', 'المبلغ لازم يكون أكبر من صفر.'],
    ]);

    it('makes the money due again when a receipt is voided', function (): void {
        $payment = pay('450');

        app(VoidPayment::class)->handle($payment, $this->cashier, 'خطأ في المبلغ');
        app(VoidPayment::class)->handle($payment->refresh(), $this->cashier, 'twice');

        expect($payment->refresh())
            ->isVoided()->toBeTrue()
            ->void_reason->toBe('خطأ في المبلغ')
            ->and((string) $this->student->balance())->toBe('600.00');
    });

    it('stops asking for a waived charge', function (): void {
        pay('100');

        app(WaiveCharge::class)->handle($this->november->refresh(), $this->cashier);

        expect((string) $this->student->balance())->toBe('300.00')
            ->and($this->november->refresh()->paid_amount)->toBe('100.00');
    });
});

it('splits revenue between the center and each teacher by the share recorded on each charge', function (): void {
    $physics = StudyGroup::factory()->create(['center_share_percentage' => 50]);
    $chemistry = StudyGroup::factory()->create();
    Charge::factory()->for($this->student, 'student')->for($physics)->create(['amount' => 300, 'center_share_percentage' => 30]);
    Charge::factory()->for($this->student, 'student')->for($chemistry)->forMonth('2026-11-01')->create(['amount' => 200, 'center_share_percentage' => 25]);

    $this->travelTo(Carbon::parse('2026-12-10 12:00'));
    pay('500');
    app(VoidPayment::class)->handle(pay('0.01', student: tap(Student::factory()->create(), fn (Student $other) => Charge::factory()->for($other, 'student')->for($physics)->create(['amount' => 10]))), $this->cashier, 'mistake');

    $lines = app(SummarizeRevenue::class)
        ->handle(Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'))
        ->map(fn (array $line): array => array_map(fn (mixed $value): string => (string) $value, $line))
        ->keyBy('teacher');

    expect($lines[$physics->teacher->name])->toBe(['teacher' => $physics->teacher->name, 'collected' => '300.00', 'center_share' => '90.00', 'teacher_share' => '210.00'])
        ->and($lines[$chemistry->teacher->name])->toBe(['teacher' => $chemistry->teacher->name, 'collected' => '200.00', 'center_share' => '50.00', 'teacher_share' => '150.00'])
        ->and(app(SummarizeRevenue::class)->handle(Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30')))->toBeEmpty();
});
