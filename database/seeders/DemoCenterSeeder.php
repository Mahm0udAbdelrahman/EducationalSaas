<?php

namespace Database\Seeders;

use App\Actions\Attendance\CloseSession;
use App\Actions\Attendance\OpenSessionsForDate;
use App\Actions\Finance\CollectPayment;
use App\Actions\Finance\GenerateMonthlyCharges;
use App\Enums\AttendanceStatus;
use App\Enums\BillingCycle;
use App\Enums\GuardianRelationship;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Enums\Weekday;
use App\Models\ClassSession;
use App\Models\Guardian;
use App\Models\GuardianMessage;
use App\Models\Room;
use App\Models\Stage;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\User;
use Brick\Math\RoundingMode;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

/**
 * Academic demo data for one tenant. Run it inside the tenant's context.
 */
class DemoCenterSeeder extends Seeder
{
    public function run(): void
    {
        $stages = collect(['الصف الأول الثانوي', 'الصف الثاني الثانوي', 'الصف الثالث الثانوي'])
            ->map(fn (string $name, int $index): Stage => Stage::create(['name' => $name, 'sort_order' => $index + 1]));

        $physics = Subject::create(['name' => 'الفيزياء']);
        $chemistry = Subject::create(['name' => 'الكيمياء']);

        [$firstRoom, $secondRoom] = [Room::create(['name' => 'قاعة 1', 'capacity' => 60]), Room::create(['name' => 'قاعة 2', 'capacity' => 40])];

        $physicsTeacher = User::factory()->teacher()->create(['name' => 'مستر محمد علي', 'phone' => '01000000011']);
        $chemistryTeacher = User::factory()->teacher()->create(['name' => 'مستر خالد حسن', 'phone' => '01000000012']);

        $physicsGroup = StudyGroup::create([
            'name' => 'فيزياء 3 ث - السبت والثلاثاء',
            'teacher_id' => $physicsTeacher->id,
            'subject_id' => $physics->id,
            'stage_id' => $stages[2]->id,
            'capacity' => 50,
            'billing_cycle' => BillingCycle::Monthly,
            'price' => 300,
            'center_share_percentage' => 30,
        ]);
        $physicsGroup->schedules()->createMany([
            ['day_of_week' => Weekday::Saturday, 'starts_at' => '16:00', 'ends_at' => '18:00', 'room_id' => $firstRoom->id],
            ['day_of_week' => Weekday::Tuesday, 'starts_at' => '16:00', 'ends_at' => '18:00', 'room_id' => $firstRoom->id],
        ]);

        $chemistryGroup = StudyGroup::create([
            'name' => 'كيمياء 3 ث - الأحد',
            'teacher_id' => $chemistryTeacher->id,
            'subject_id' => $chemistry->id,
            'stage_id' => $stages[2]->id,
            'billing_cycle' => BillingCycle::PerSession,
            'price' => 80,
            'center_share_percentage' => 25,
        ]);
        $chemistryGroup->schedules()->create(['day_of_week' => Weekday::Sunday, 'starts_at' => '18:00', 'ends_at' => '20:00', 'room_id' => $secondRoom->id]);

        Student::factory()
            ->count(12)
            ->withProfile(['stage_id' => $stages[2]->id])
            ->create()
            ->each(function (Student $student, int $index) use ($physicsGroup, $chemistryGroup): void {
                $student->guardians()->attach(Guardian::factory()->create(), ['relationship' => GuardianRelationship::Father]);
                $physicsGroup->students()->attach($student, ['enrolled_at' => now()]);

                if ($index % 2 === 0) {
                    $chemistryGroup->students()->attach($student, ['enrolled_at' => now()]);
                }
            });

        $this->seedAttendanceHistory();
        $this->seedFinances($physicsGroup);

        GuardianMessage::factory()
            ->failed('(#131026) Message undeliverable: the number is not on WhatsApp')
            ->for($physicsGroup->students()->first(), 'student')
            ->create();
    }

    /**
     * This month's fees, a couple of discounts, and receipts covering most of what is due.
     */
    private function seedFinances(StudyGroup $physicsGroup): void
    {
        $owner = User::query()->where('role', UserRole::Owner)->firstOrFail();
        [$orphan, $sibling] = $physicsGroup->students()->take(2)->get();

        $physicsGroup->students()->updateExistingPivot($orphan->id, ['discount_percentage' => 100]);
        $physicsGroup->students()->updateExistingPivot($sibling->id, ['discount_percentage' => 25]);

        app(GenerateMonthlyCharges::class)->handle(today());

        Student::query()
            ->whereHas('charges', fn (Builder $query) => $query->outstanding())
            ->get()
            ->each(function (Student $student, int $index) use ($owner): void {
                if ($index % 4 === 3) {
                    return;
                }

                $due = $student->balance();
                $amount = $index % 4 === 2 ? $due->dividedBy(2, 2, RoundingMode::Down) : $due;

                app(CollectPayment::class)->handle($student, (string) $amount, fake()->randomElement(PaymentMethod::cases()), $owner);
            });
    }

    /**
     * Two weeks of closed sessions, so attendance sheets and student histories have something to show.
     */
    private function seedAttendanceHistory(): void
    {
        $owner = User::query()->where('role', UserRole::Owner)->firstOrFail();

        foreach (CarbonPeriod::create(today()->subDays(14), today()->subDay()) as $day) {
            app(OpenSessionsForDate::class)->handle($day);
        }

        ClassSession::query()
            ->where('date', '<', today())
            ->with('studyGroup.students')
            ->each(function (ClassSession $session) use ($owner): void {
                foreach ($session->studyGroup->students as $student) {
                    $status = fake()->randomElement([...array_fill(0, 16, AttendanceStatus::Present), AttendanceStatus::Late, AttendanceStatus::Late, null, null]);

                    if ($status !== null) {
                        $session->attendances()->create([
                            'student_id' => $student->id,
                            'status' => $status,
                            'checked_in_at' => $session->startsAt()->addMinutes($status === AttendanceStatus::Late ? fake()->numberBetween(20, 45) : fake()->numberBetween(-15, 10)),
                            'recorded_by' => $owner->id,
                        ]);
                    }
                }

                app(CloseSession::class)->handle($session, $owner);
            });
    }
}
