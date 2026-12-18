<?php

namespace App\Actions\Students;

use App\Actions\Groups\EnrollStudent;
use App\Data\StudentImportResult;
use App\Enums\GuardianRelationship;
use App\Exceptions\GroupIsFull;
use App\Exceptions\InvalidImportFile;
use App\Exceptions\PlanLimitReached;
use App\Models\Guardian;
use App\Models\Stage;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\User;
use App\Rules\EgyptianPhone;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ReaderInterface;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Imports students, and optionally their guardians, from the first sheet of an Excel or CSV file.
 * Each row is saved on its own, so one bad row never blocks the rest of the sheet.
 */
class ImportStudents
{
    public const int MAX_ROWS = 2000;

    /**
     * The template's headers, keyed by field. Each field also accepts the listed alternative headers.
     *
     * @var array<string, list<string>>
     */
    private const array COLUMNS = [
        'name' => ['اسم الطالب', 'الاسم', 'name'],
        'phone' => ['موبايل الطالب', 'رقم الموبايل', 'الموبايل', 'phone'],
        'stage' => ['المرحلة الدراسية', 'المرحلة', 'stage'],
        'school' => ['المدرسة', 'school'],
        'guardian_name' => ['اسم ولي الأمر', 'guardian_name'],
        'guardian_phone' => ['موبايل ولي الأمر', 'رقم ولي الأمر', 'guardian_phone'],
        'relationship' => ['صلة القرابة', 'relationship'],
    ];

    public function __construct(private readonly EnrollStudent $enrollStudent) {}

    /**
     * @throws InvalidImportFile
     */
    public function handle(string $path, string $extension, ?Stage $defaultStage = null, ?StudyGroup $group = null): StudentImportResult
    {
        $rows = $this->readRows($path, $extension);
        $stageIds = Stage::query()->pluck('id', 'name');
        $imported = $notEnrolled = 0;
        $failures = [];

        foreach ($rows as $rowNumber => $row) {
            $row['phone'] = EgyptianPhone::normalize($row['phone'] ?? '');
            $row['guardian_phone'] = filled($row['guardian_phone'] ?? null) ? EgyptianPhone::normalize($row['guardian_phone']) : null;
            $row['stage_id'] = filled($row['stage'] ?? null) ? $stageIds->get($row['stage']) : $defaultStage?->getKey();

            $validator = Validator::make($row, [
                'name' => ['required', 'string', 'max:255'],
                'phone' => ['required', new EgyptianPhone, Rule::unique(User::class, 'phone')],
                'stage_id' => ['required'],
                'school' => ['nullable', 'string', 'max:255'],
                'guardian_name' => ['nullable', 'string', 'max:255'],
                'guardian_phone' => ['nullable', new EgyptianPhone, 'different:phone'],
            ], [
                'stage_id.required' => filled($row['stage'] ?? null)
                    ? __('Stage ":stage" does not exist.', ['stage' => $row['stage']])
                    : __('The stage is missing and no default stage was chosen.'),
            ], [
                'name' => __('Name'),
                'phone' => __('Mobile number'),
                'school' => __('School'),
                'guardian_name' => __('Guardian name'),
                'guardian_phone' => __('Guardian mobile'),
            ]);

            $guardian = $validator->passes() ? $this->findOrMakeGuardian($row) : null;

            if ($validator->fails() || $guardian === false) {
                $failures[] = [
                    'row' => $rowNumber,
                    'reason' => $validator->errors()->first() ?: __('The guardian mobile belongs to someone who is not a guardian.'),
                ];

                continue;
            }

            try {
                $student = $this->createStudent($row, $guardian);
            } catch (PlanLimitReached $exception) {
                $failures[] = ['row' => $rowNumber, 'reason' => $exception->getMessage()];

                continue;
            }

            $imported++;

            if ($group === null) {
                continue;
            }

            try {
                $this->enrollStudent->handle($group, $student);
            } catch (GroupIsFull) {
                $notEnrolled++;
            }
        }

        return new StudentImportResult($imported, $notEnrolled, $failures);
    }

    /**
     * Write an empty sheet with the expected headers and one example row.
     */
    public function writeTemplate(string $outputPath): void
    {
        $writer = new XlsxWriter;
        $writer->openToFile($outputPath);
        $writer->addRow(Row::fromValues(array_column(self::COLUMNS, 0)));
        $writer->addRow(Row::fromValues(['أحمد محمد علي', '01012345678', Stage::query()->orderBy('sort_order')->value('name') ?? '', 'مدرسة الأمل', 'محمد علي', '01112345678', 'الأب']));
        $writer->close();
    }

    /**
     * @return array<int, array<string, string>> Rows keyed by their number in the sheet.
     *
     * @throws InvalidImportFile
     */
    private function readRows(string $path, string $extension): array
    {
        $reader = $this->makeReader($extension);
        $reader->open($path);

        try {
            $columns = null;
            $rows = [];

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $rowNumber => $row) {
                    $values = array_map($this->cellToString(...), $row->toArray());

                    if (array_filter($values, filled(...)) === []) {
                        continue;
                    }

                    if ($columns === null) {
                        $columns = $this->mapColumns($values);

                        continue;
                    }

                    throw_if(count($rows) >= self::MAX_ROWS, InvalidImportFile::class, __('A file can contain at most :count students.', ['count' => self::MAX_ROWS]));

                    $rows[$rowNumber] = array_map(fn (int $index): string => $values[$index] ?? '', $columns);
                }

                break;
            }
        } finally {
            $reader->close();
        }

        throw_if($rows === [], InvalidImportFile::class, __('The file has no students.'));

        return $rows;
    }

    private function makeReader(string $extension): ReaderInterface
    {
        return match (Str::lower($extension)) {
            'xlsx' => new XlsxReader,
            'csv', 'txt' => new CsvReader,
            default => throw new InvalidImportFile(__('Only Excel (.xlsx) and CSV files can be imported.')),
        };
    }

    /**
     * @param  list<string>  $headers
     * @return array<string, int> Column index of each field found in the header row.
     *
     * @throws InvalidImportFile
     */
    private function mapColumns(array $headers): array
    {
        $normalizedHeaders = array_map(fn (string $header): string => Str::lower(trim($header)), $headers);
        $columns = [];

        foreach (self::COLUMNS as $field => $aliases) {
            foreach ($aliases as $alias) {
                $index = array_search(Str::lower($alias), $normalizedHeaders, true);

                if ($index !== false) {
                    $columns[$field] = $index;

                    break;
                }
            }
        }

        throw_unless(isset($columns['name'], $columns['phone']), InvalidImportFile::class, __('The file must have a student name column and a mobile number column. Download the template to see the expected columns.'));

        return $columns;
    }

    private function cellToString(mixed $value): string
    {
        return match (true) {
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            is_float($value) && floor($value) === $value => (string) (int) $value,
            default => trim((string) $value),
        };
    }

    /**
     * @param  array<string, mixed>  $row
     * @return Guardian|false|null The guardian to link, null when the row has none, or false when the mobile belongs to a non-guardian.
     */
    private function findOrMakeGuardian(array $row): Guardian|false|null
    {
        if ($row['guardian_phone'] === null) {
            return null;
        }

        $existing = User::query()->firstWhere('phone', $row['guardian_phone']);

        if ($existing !== null) {
            return Guardian::query()->find($existing->getKey()) ?? false;
        }

        return new Guardian([
            'name' => filled($row['guardian_name'] ?? null) ? $row['guardian_name'] : __('Guardian of :student', ['student' => $row['name']]),
            'phone' => $row['guardian_phone'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function createStudent(array $row, ?Guardian $guardian): Student
    {
        return DB::transaction(function () use ($row, $guardian): Student {
            $student = Student::query()->create(['name' => $row['name'], 'phone' => $row['phone']]);
            $student->profile()->create(['stage_id' => $row['stage_id'], 'school' => ($row['school'] ?? '') ?: null]);

            if ($guardian !== null) {
                $guardian->save();
                $student->guardians()->attach($guardian, ['relationship' => $this->relationship($row['relationship'] ?? '')]);
            }

            return $student;
        });
    }

    private function relationship(string $value): GuardianRelationship
    {
        return match (Str::lower(trim($value))) {
            'الأب', 'الاب', 'أب', 'اب', 'father' => GuardianRelationship::Father,
            'الأم', 'الام', 'أم', 'ام', 'mother' => GuardianRelationship::Mother,
            default => GuardianRelationship::Other,
        };
    }
}
