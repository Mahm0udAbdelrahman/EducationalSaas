<?php

use App\Actions\Courses\PurchaseCourse;
use App\Actions\Exams\StartExamAttempt;
use App\Actions\Exams\SubmitExamAttempt;
use App\Actions\Wallet\GenerateRechargeCodes;
use App\Actions\Wallet\RedeemRechargeCode;
use App\Enums\WalletTransactionType;
use App\Exceptions\ExamUnavailable;
use App\Exceptions\WalletOperationFailed;
use App\Filament\Dashboard\Resources\Exams\Pages\EditQuestions;
use App\Filament\Dashboard\Resources\RechargeCodes\Pages\ManageRechargeCodes;
use App\Jobs\UploadLessonVideo;
use App\Models\Course;
use App\Models\CoursePurchase;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\ExamResult;
use App\Models\Guardian;
use App\Models\Lesson;
use App\Models\RechargeCode;
use App\Models\Stage;
use App\Models\Student;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    enterTenant();

    config(['services.bunny.library_id' => '4242', 'services.bunny.api_key' => 'bunny-key', 'services.bunny.token_key' => 'token-key']);

    $this->owner = User::factory()->owner()->create();
    $this->student = Student::factory()->withProfile()->create(['phone' => '01011111111']);
    $this->course = Course::factory()->create(['title' => 'فيزياء أونلاين', 'price' => 200]);
});

function fundWallet(Student $student, string $amount): void
{
    WalletTransaction::factory()->for($student, 'student')->create(['amount' => $amount]);
}

describe('wallet', function (): void {
    it('generates unique codes that each top up a wallet once', function (): void {
        $codes = app(GenerateRechargeCodes::class)->handle(3, '100', 'دفعة ديسمبر', $this->owner);

        expect($codes->pluck('code')->unique())->toHaveCount(3)
            ->and($codes->first()->code)->toMatch('/^[A-HJ-NP-Z2-9]{12}$/');

        $typed = strtolower($codes->first()->formattedCode());
        app(RedeemRechargeCode::class)->handle($this->student, $typed);

        expect((string) $this->student->walletBalance())->toBe('100.00')
            ->and($codes->first()->refresh()->redeemed_by)->toBe($this->student->id);

        expect(fn () => app(RedeemRechargeCode::class)->handle(Student::factory()->create(), $typed))
            ->toThrow(WalletOperationFailed::class, __('This code has already been used.'));
    });

    it('refuses unknown and expired codes', function (): void {
        RechargeCode::factory()->create(['code' => 'ABCDEFGHJKMN', 'expires_at' => now()->subDay()]);

        expect(fn () => app(RedeemRechargeCode::class)->handle($this->student, 'NOPE'))->toThrow(WalletOperationFailed::class, __('This code is not valid.'))
            ->and(fn () => app(RedeemRechargeCode::class)->handle($this->student, 'ABCD-EFGH-JKMN'))->toThrow(WalletOperationFailed::class, __('This code has expired.'));
    });

    it('lets a parent recharge their child\'s wallet from the portal', function (): void {
        $father = Guardian::factory()->create();
        $father->students()->attach($this->student, ['relationship' => 'father']);
        RechargeCode::factory()->create(['code' => 'ABCDEFGHJKMN', 'amount' => 150]);

        $this->actingAs($father)
            ->post("http://mostkbal.test/portal/students/{$this->student->id}/wallet/redeem", ['code' => 'abcd-efgh-jkmn'])
            ->assertSessionHasNoErrors();

        expect((string) $this->student->walletBalance())->toBe('150.00');
    });
});

describe('courses', function (): void {
    it('buys a course from the wallet, once, and only with enough balance', function (): void {
        fundWallet($this->student, '150');

        expect(fn () => app(PurchaseCourse::class)->handle($this->student, $this->course))
            ->toThrow(WalletOperationFailed::class, __('Your wallet does not have enough balance. You need :amount EGP more.', ['amount' => '50.00']));

        fundWallet($this->student, '100');
        $purchase = app(PurchaseCourse::class)->handle($this->student, $this->course);

        expect($purchase->price)->toBe('200.00')
            ->and((string) $this->student->walletBalance())->toBe('50.00')
            ->and($this->student->walletTransactions()->where('type', WalletTransactionType::Purchase)->sole()->amount)->toBe('-200.00');

        expect(fn () => app(PurchaseCourse::class)->handle($this->student, $this->course))
            ->toThrow(WalletOperationFailed::class, __('You already have this course.'));
    });

    it('does not sell unpublished courses or courses for another stage', function (array $attributes): void {
        fundWallet($this->student, '500');
        $this->course->update($attributes);

        expect(fn () => app(PurchaseCourse::class)->handle($this->student->load('profile'), $this->course))
            ->toThrow(WalletOperationFailed::class, __('This course is not available.'));
    })->with([
        'unpublished' => fn () => ['is_published' => false],
        'other stage' => fn () => ['stage_id' => Stage::factory()->create()->id],
    ]);

    it('plays a lesson only for buyers, through an expiring signed link with a watermark', function (): void {
        $lesson = Lesson::factory()->for($this->course)->create(['bunny_video_id' => '11111111-2222-3333-4444-555555555555']);
        $url = "http://mostkbal.test/portal/students/{$this->student->id}/lessons/{$lesson->id}";

        $this->actingAs($this->student)->get($url)->assertForbidden();

        CoursePurchase::factory()->for($this->course)->for($this->student, 'student')->create();
        $this->freezeTime();
        $expires = now()->addHour()->getTimestamp();

        $this->actingAs($this->student)->get($url)
            ->assertOk()
            ->assertSee('https://iframe.mediadelivery.net/embed/4242/11111111-2222-3333-4444-555555555555?token='.hash('sha256', 'token-key11111111-2222-3333-4444-555555555555'.$expires).'&amp;expires='.$expires, escape: false)
            ->assertSee('01011111111');
    });

    it('stops access when a time-limited purchase expires', function (): void {
        $lesson = Lesson::factory()->for($this->course)->create();
        CoursePurchase::factory()->for($this->course)->for($this->student, 'student')->create(['expires_at' => now()->subDay()]);

        $this->actingAs($this->student)->get("http://mostkbal.test/portal/students/{$this->student->id}/lessons/{$lesson->id}")->assertForbidden();
    });

    it('sends an uploaded video on to Bunny Stream and removes the local copy', function (): void {
        Storage::fake('local');
        Storage::disk('local')->put('lesson-uploads/video.mp4', 'fake-video');
        Http::fake([
            'video.bunnycdn.com/library/4242/videos' => Http::response(['guid' => 'abc-123']),
            'video.bunnycdn.com/library/4242/videos/abc-123' => Http::response(['success' => true]),
        ]);
        $lesson = Lesson::factory()->for($this->course)->create(['bunny_video_id' => null, 'video_status' => null]);

        UploadLessonVideo::dispatchSync($lesson, 'lesson-uploads/video.mp4');

        expect($lesson->refresh())->bunny_video_id->toBe('abc-123')->video_status->toBe('processing');
        Storage::disk('local')->assertMissing('lesson-uploads/video.mp4');
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT' && $request->hasHeader('AccessKey', 'bunny-key') && $request->body() === 'fake-video');
    });
});

describe('online exams', function (): void {
    beforeEach(function (): void {
        CoursePurchase::factory()->for($this->course)->for($this->student, 'student')->create();
        $this->exam = Exam::factory()->for($this->course)->online()->create(['study_group_id' => null, 'max_score' => 3]);
        $this->first = ExamQuestion::factory()->for($this->exam)->create(['correct_option' => 1, 'marks' => 1]);
        $this->second = ExamQuestion::factory()->for($this->exam)->create(['correct_option' => 2, 'marks' => 2]);
    });

    it('grades the answers and records the score as the exam result', function (): void {
        $attempt = app(StartExamAttempt::class)->handle($this->exam, $this->student);
        expect(app(StartExamAttempt::class)->handle($this->exam, $this->student)->id)->toBe($attempt->id);

        app(SubmitExamAttempt::class)->handle($attempt, [$this->first->id => 1, $this->second->id => 0, 999 => 3]);

        expect($attempt->refresh()->score)->toBe('1.00')
            ->and(ExamResult::query()->sole())->score->toBe('1.00')->student_id->toBe($this->student->id);
    });

    it('ignores answers sent long after the time limit', function (): void {
        $attempt = app(StartExamAttempt::class)->handle($this->exam, $this->student);
        $this->travel(35)->minutes();

        app(SubmitExamAttempt::class)->handle($attempt, [$this->first->id => 1, $this->second->id => 2]);

        expect($attempt->refresh()->score)->toBe('0.00');
    });

    it('is only open to the course\'s students, during its window', function (): void {
        expect(fn () => app(StartExamAttempt::class)->handle($this->exam, Student::factory()->create()))->toThrow(ExamUnavailable::class);

        $this->exam->update(['closes_at' => now()->subMinute()]);
        expect(fn () => app(StartExamAttempt::class)->handle($this->exam, $this->student))->toThrow(ExamUnavailable::class);
    });

    it('is taken by the student in the portal, not by their parent', function (): void {
        $father = Guardian::factory()->create();
        $father->students()->attach($this->student, ['relationship' => 'father']);
        $url = "http://mostkbal.test/portal/students/{$this->student->id}/exams/{$this->exam->id}";

        $this->actingAs($father)->get($url)->assertNotFound();

        $this->actingAs($this->student)->post("{$url}/start")->assertRedirect($url);
        $this->actingAs($this->student)->get($url)->assertOk()->assertSee($this->first->body);
        $this->actingAs($this->student)->post($url, ['answers' => [$this->first->id => 1, $this->second->id => 2]])->assertRedirect($url);
        $this->actingAs($this->student)->get($url)->assertSee('3 / 3');
    });
});

describe('dashboard', function (): void {
    it('opens the online learning screens', function (string $path): void {
        Lesson::factory()->for($this->course)->create();

        $this->actingAs($this->owner)->get("http://mostkbal.test/dashboard/{$path}")->assertOk();
    })->with([
        'courses' => 'courses',
        'new course' => 'courses/create',
        'course with lessons' => fn () => 'courses/'.Course::query()->first()->id.'/edit',
        'recharge codes' => 'recharge-codes',
        'exam questions' => fn () => 'exams/'.Exam::factory()->for(Course::query()->first())->online()->create(['study_group_id' => null])->id.'/questions',
    ]);

    it('generates a batch of codes and prints the unused ones', function (): void {
        $this->actingAs($this->owner);

        livewire(ManageRechargeCodes::class)
            ->callAction('generate', ['count' => 5, 'amount' => 50, 'batch' => 'مكتبة النور'])
            ->assertHasNoActionErrors();

        expect(RechargeCode::query()->where('batch', 'مكتبة النور')->count())->toBe(5);

        $this->get('http://mostkbal.test/print/recharge-codes?batch='.urlencode('مكتبة النور'))
            ->assertOk()
            ->assertSee(RechargeCode::query()->first()->formattedCode());
    });

    it('sets an online exam\'s full mark from its questions', function (): void {
        $this->actingAs($this->owner);
        $exam = Exam::factory()->for($this->course)->online()->create(['study_group_id' => null, 'max_score' => 20]);

        livewire(EditQuestions::class, ['record' => $exam->getRouteKey()])
            ->fillForm(['questions' => [
                ['body' => 'سرعة الضوء؟', 'options' => [['text' => 'أ'], ['text' => 'ب'], ['text' => 'ج']], 'correct_option' => 1, 'marks' => 2],
                ['body' => 'وحدة القوة؟', 'options' => [['text' => 'نيوتن'], ['text' => 'جول']], 'correct_option' => 0, 'marks' => 1.5],
            ]])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($exam->refresh()->max_score)->toBe('3.50')
            ->and($exam->questions()->pluck('options')->first())->toBe(['أ', 'ب', 'ج']);
    });
});
