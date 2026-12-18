<?php

use App\Actions\Students\ImportStudents;
use App\Enums\GuardianRelationship;
use App\Exceptions\InvalidImportFile;
use App\Filament\Dashboard\Resources\Students\Pages\ListStudents;
use App\Models\Guardian;
use App\Models\Stage;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    enterTenant();

    $this->stage = Stage::factory()->create(['name' => 'الصف الثالث الثانوي']);
});

/**
 * Write the rows to a spreadsheet file and return its path.
 *
 * @param  list<list<mixed>>  $rows
 */
function spreadsheet(array $rows, string $extension = 'xlsx'): string
{
    $path = tempnam(sys_get_temp_dir(), 'import');
    $writer = $extension === 'csv' ? new CsvWriter : new XlsxWriter;
    $writer->openToFile($path);
    $writer->addRows(array_map(Row::fromValues(...), $rows));
    $writer->close();

    return $path;
}

it('imports students with their profile and guardian', function (): void {
    $path = spreadsheet([
        ['اسم الطالب', 'موبايل الطالب', 'المرحلة الدراسية', 'المدرسة', 'اسم ولي الأمر', 'موبايل ولي الأمر', 'صلة القرابة'],
        ['أحمد محمد', 1012345678, 'الصف الثالث الثانوي', 'مدرسة الأمل', 'محمد علي', '01112345678', 'الأم'],
    ]);

    $result = app(ImportStudents::class)->handle($path, 'xlsx');

    $student = Student::query()->with(['profile', 'guardians'])->sole();

    expect($result->imported)->toBe(1)
        ->and($result->failures)->toBe([])
        ->and($student->phone)->toBe('01012345678')
        ->and($student->profile->code)->toBe('1001')
        ->and($student->profile->stage_id)->toBe($this->stage->id)
        ->and($student->profile->school)->toBe('مدرسة الأمل')
        ->and($student->guardians->sole()->phone)->toBe('01112345678')
        ->and($student->guardians->sole()->pivot->relationship)->toBe(GuardianRelationship::Mother->value);
});

it('links siblings in the same sheet to one guardian', function (): void {
    $path = spreadsheet([
        ['الاسم', 'الموبايل', 'موبايل ولي الأمر'],
        ['الأخ الكبير', '01011111111', '01199999999'],
        ['الأخ الصغير', '01022222222', '01199999999'],
    ]);

    app(ImportStudents::class)->handle($path, 'xlsx', defaultStage: $this->stage);

    expect(Guardian::query()->sole()->students()->count())->toBe(2);
});

it('skips bad rows, reports why, and imports the rest', function (): void {
    User::factory()->teacher()->create(['phone' => '01055555555']);

    $path = spreadsheet([
        ['الاسم', 'الموبايل', 'المرحلة', 'موبايل ولي الأمر'],
        ['سليم', '01011111111', '', ''],
        ['رقم مكرر', '01055555555', '', ''],
        ['رقم غلط', '12345', '', ''],
        ['مرحلة مش موجودة', '01022222222', 'الصف العاشر', ''],
        ['ولي أمر مدرس', '01033333333', '', '01055555555'],
    ]);

    $result = app(ImportStudents::class)->handle($path, 'xlsx', defaultStage: $this->stage);

    expect($result->imported)->toBe(1)
        ->and(array_column($result->failures, 'row'))->toBe([3, 4, 5, 6])
        ->and($result->failures[2]['reason'])->toBe('المرحلة "الصف العاشر" مش موجودة.')
        ->and($result->failures[3]['reason'])->toBe('موبايل ولي الأمر ده مسجل لشخص مش ولي أمر.')
        ->and(Student::query()->pluck('name')->all())->toBe(['سليم']);
});

it('requires a stage when no default stage is chosen', function (): void {
    $path = spreadsheet([['الاسم', 'الموبايل'], ['طالب', '01011111111']]);

    $result = app(ImportStudents::class)->handle($path, 'xlsx');

    expect($result->imported)->toBe(0)
        ->and($result->failures)->toBe([['row' => 2, 'reason' => 'المرحلة مش موجودة ومفيش مرحلة افتراضية.']]);
});

it('enrolls imported students until the group is full', function (): void {
    $group = StudyGroup::factory()->withCapacity(1)->create();
    $path = spreadsheet([['الاسم', 'الموبايل'], ['الأول', '01011111111'], ['التاني', '01022222222']]);

    $result = app(ImportStudents::class)->handle($path, 'xlsx', defaultStage: $this->stage, group: $group);

    expect($result->imported)->toBe(2)
        ->and($result->notEnrolled)->toBe(1)
        ->and($group->students()->pluck('name')->all())->toBe(['الأول']);
});

it('reads CSV files', function (): void {
    $path = spreadsheet([['name', 'phone'], ['Student', '01011111111']], 'csv');

    expect(app(ImportStudents::class)->handle($path, 'csv', defaultStage: $this->stage)->imported)->toBe(1);
});

it('rejects a file it cannot import', function (string $path, string $extension, string $message): void {
    expect(fn () => app(ImportStudents::class)->handle($path, $extension))->toThrow(InvalidImportFile::class, $message);
})->with([
    'missing required columns' => fn () => [spreadsheet([['المدرسة'], ['مدرسة الأمل']]), 'xlsx', 'لازم الملف يكون فيه عمود لاسم الطالب وعمود لرقم الموبايل. نزّل النموذج عشان تشوف الأعمدة المطلوبة.'],
    'no rows' => fn () => [spreadsheet([['الاسم', 'الموبايل']]), 'xlsx', 'الملف مفيهوش طلاب.'],
    'unsupported type' => fn () => [spreadsheet([['الاسم', 'الموبايل']]), 'pdf', 'ينفع تستورد ملفات Excel (.xlsx) أو CSV بس.'],
]);

it('imports from the students page', function (): void {
    Storage::fake('livewire_tmp');
    $path = spreadsheet([['الاسم', 'الموبايل'], ['طالب', '01011111111']]);

    $this->actingAs(User::factory()->owner()->create());

    livewire(ListStudents::class)
        ->callAction('import', [
            'file' => UploadedFile::fake()->createWithContent('students.xlsx', file_get_contents($path)),
            'stage_id' => $this->stage->id,
        ])
        ->assertHasNoFormErrors()
        ->assertNotified('اتسجل 1 طالب.');

    expect(Student::query()->sole()->name)->toBe('طالب');
});
