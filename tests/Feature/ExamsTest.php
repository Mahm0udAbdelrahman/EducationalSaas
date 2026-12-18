<?php

use App\Actions\Exams\PublishExamResults;
use App\Actions\Exams\RecordExamScore;
use App\Enums\GuardianMessageType;
use App\Enums\Permission;
use App\Exceptions\InvalidExamScore;
use App\Filament\Dashboard\Resources\Exams\Pages\EnterGrades;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Guardian;
use App\Models\GuardianMessage;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Http;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    enterTenant(['name' => 'سنتر المستقبل']);

    config(['services.whatsapp.phone_number_id' => '1001', 'services.whatsapp.access_token' => 'platform-token']);
    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.OK']]])]);

    $this->owner = User::factory()->owner()->create();
    $this->group = StudyGroup::factory()->create(['name' => 'فيزياء 3 ث']);
    $this->students = Student::factory()->withProfile()->count(4)->create();
    $this->group->students()->attach($this->students, ['enrolled_at' => now()]);
    $this->exam = Exam::factory()->for($this->group)->create(['title' => 'امتحان الباب الأول', 'max_score' => 20]);
});

function grade(Student $student, ?string $score): ExamResult
{
    return app(RecordExamScore::class)->handle(test()->exam, $student, $score, test()->owner);
}

it('ranks students with ties sharing a place and absent students left out', function (): void {
    [$first, $second, $third, $absent] = $this->students;
    grade($first, '18');
    grade($second, '15.5');
    grade($third, '18');
    grade($absent, null);

    expect($this->exam->ranks()->all())->toBe([$first->id => 1, $third->id => 1, $second->id => 3])
        ->and($this->exam->averageScore())->toBe(17.17)
        ->and(ExamResult::query()->where('student_id', $absent->id)->sole()->was_absent)->toBeTrue();
});

it('rejects a score above the full mark or for a student outside the group', function (Closure $student, string $score): void {
    grade($student(), $score);
})->with([
    'above full mark' => [fn () => test()->students[0], '21'],
    'not in the group' => [fn () => Student::factory()->create(), '10'],
])->throws(InvalidExamScore::class);

it('enters grades from the grade sheet', function (): void {
    $this->actingAs($this->owner);
    $student = $this->students[0];

    $sheet = livewire(EnterGrades::class, ['record' => $this->exam->getRouteKey()]);
    $sheet->call('updateTableColumnState', 'score', (string) $student->id, '17');

    expect(ExamResult::query()->sole())->score->toBe('17.00')->recorded_by->toBe($this->owner->id);

    $sheet->call('updateTableColumnState', 'score', (string) $student->id, '');
    expect(ExamResult::query()->exists())->toBeFalse();

    $sheet->callAction(TestAction::make('absent')->table($student));
    expect(ExamResult::query()->sole()->was_absent)->toBeTrue();
});

it('sends each graded student\'s score and place to their parents once', function (): void {
    [$first, $second] = $this->students;
    $father = Guardian::factory()->create(['phone' => '01011111111']);
    $first->guardians()->attach($father, ['relationship' => 'father']);
    $second->guardians()->attach(Guardian::factory()->create(), ['relationship' => 'mother']);
    grade($first, '17.5');
    grade($second, '19');
    grade($this->students[2], null);

    expect(app(PublishExamResults::class)->handle($this->exam))->toBe(2)
        ->and(app(PublishExamResults::class)->handle($this->exam->refresh()))->toBe(0);

    expect(GuardianMessage::query()->where('guardian_id', $father->id)->sole())
        ->type->toBe(GuardianMessageType::ExamResult)
        ->parameters->toBe([$first->name, 'امتحان الباب الأول', '17.5 من 20', '2 من 2', 'سنتر المستقبل']);
});

it('keeps teachers to the exams of their own groups', function (): void {
    $teacher = User::factory()->teacher()->withPermissions(Permission::ManageExams)->create();

    $this->actingAs($teacher)->get("http://mostkbal.test/dashboard/exams/{$this->exam->id}/grades")->assertNotFound();

    $this->group->update(['teacher_id' => $teacher->id]);
    $this->actingAs($teacher)->get("http://mostkbal.test/dashboard/exams/{$this->exam->id}/grades")->assertOk();
});

it('prints a student report with attendance, grades and balance', function (): void {
    grade($this->students[0], '16');

    $this->actingAs($this->owner)
        ->get("http://mostkbal.test/print/students/{$this->students[0]->id}/report")
        ->assertOk()
        ->assertSee('امتحان الباب الأول')
        ->assertSee('16 / 20 (80%)', escape: false);
});
