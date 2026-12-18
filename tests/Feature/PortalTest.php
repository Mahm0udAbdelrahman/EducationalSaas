<?php

use App\Actions\Portal\SendLoginCode;
use App\Models\Charge;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Guardian;
use App\Models\GuardianMessage;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    enterTenant();

    config(['services.whatsapp.phone_number_id' => '1001', 'services.whatsapp.access_token' => 'platform-token']);
    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.OK']]])]);

    $this->father = Guardian::factory()->create(['phone' => '01011111111']);
    $this->son = Student::factory()->withProfile()->create(['name' => 'أحمد سامي']);
    $this->daughter = Student::factory()->withProfile()->create(['name' => 'منى سامي']);
    $this->father->students()->attach([$this->son->id, $this->daughter->id], ['relationship' => 'father']);
});

function sentLoginCode(): string
{
    $code = null;

    Http::assertSent(function (Request $request) use (&$code): bool {
        if (($request['template']['name'] ?? null) !== 'login_code') {
            return false;
        }

        $code = $request['template']['components'][0]['parameters'][0]['text'];

        return $request['template']['components'][1]['sub_type'] === 'url';
    });

    return $code;
}

it('signs a parent in with a code sent on WhatsApp, without logging the code', function (): void {
    $this->post('http://mostkbal.test/portal/login', ['phone' => '+20 101 111 1111'])
        ->assertRedirect('http://mostkbal.test/portal/verify');

    $code = sentLoginCode();
    expect($code)->toMatch('/^\d{6}$/')
        ->and(GuardianMessage::query()->exists())->toBeFalse();

    $this->post('http://mostkbal.test/portal/verify', ['code' => $code])
        ->assertRedirect('http://mostkbal.test/portal');

    $this->assertAuthenticatedAs($this->father);

    $this->get('http://mostkbal.test/portal')->assertOk()->assertSee('أحمد سامي')->assertSee('منى سامي');
});

it('rejects a wrong code and throws the code away after too many guesses', function (): void {
    $this->post('http://mostkbal.test/portal/login', ['phone' => '01011111111']);
    $code = sentLoginCode();
    $wrongCode = $code === '111111' ? '222222' : '111111';

    foreach (range(1, 5) as $attempt) {
        $this->post('http://mostkbal.test/portal/verify', ['code' => $wrongCode])->assertSessionHasErrors('code');
    }

    $this->post('http://mostkbal.test/portal/verify', ['code' => $code])->assertSessionHasErrors('code');
    $this->assertGuest();
});

it('does not reveal whether a number is registered, and never sends staff a code', function (string $phone): void {
    User::factory()->owner()->create(['phone' => '01222222222']);

    $this->post('http://mostkbal.test/portal/login', ['phone' => $phone])
        ->assertRedirect('http://mostkbal.test/portal/verify');

    Http::assertNothingSent();
})->with(['unknown' => '01555555555', 'staff' => '01222222222']);

it('limits how many codes a number can request', function (): void {
    foreach (range(1, 3) as $attempt) {
        $this->post('http://mostkbal.test/portal/login', ['phone' => '01011111111'])->assertSessionHasNoErrors();
    }

    $this->post('http://mostkbal.test/portal/login', ['phone' => '01011111111'])->assertSessionHasErrors('phone');
});

it('shows a student only to themself and their parents', function (): void {
    $stranger = Guardian::factory()->create();

    $this->actingAs($stranger)->get("http://mostkbal.test/portal/students/{$this->son->id}")->assertNotFound();
    $this->actingAs($this->daughter)->get("http://mostkbal.test/portal/students/{$this->son->id}")->assertNotFound();
    $this->actingAs($this->son)->get('http://mostkbal.test/portal')->assertRedirect("http://mostkbal.test/portal/students/{$this->son->id}");
});

it('shows the student\'s grades once published, fees due and their own receipts', function (): void {
    $group = StudyGroup::factory()->create(['name' => 'فيزياء 3 ث']);
    $group->students()->attach($this->son, ['enrolled_at' => now()]);
    $published = Exam::factory()->for($group)->published()->create(['title' => 'امتحان منشور']);
    $draft = Exam::factory()->for($group)->create(['title' => 'امتحان لسه']);
    ExamResult::factory()->for($published)->for($this->son, 'student')->create(['score' => 18]);
    ExamResult::factory()->for($draft)->for($this->son, 'student')->create(['score' => 9]);
    Charge::factory()->for($this->son, 'student')->create(['description' => 'شهر ديسمبر', 'amount' => 300]);
    $payment = Payment::factory()->for($this->son, 'student')->create();
    $othersPayment = Payment::factory()->for($this->daughter, 'student')->create();

    $this->actingAs($this->son)
        ->get("http://mostkbal.test/portal/students/{$this->son->id}")
        ->assertOk()
        ->assertSee('فيزياء 3 ث')
        ->assertSee('امتحان منشور')
        ->assertDontSee('امتحان لسه')
        ->assertSee('شهر ديسمبر');

    $this->actingAs($this->son)->get("http://mostkbal.test/print/receipts/{$payment->id}")->assertOk();
    $this->actingAs($this->son)->get("http://mostkbal.test/print/receipts/{$othersPayment->id}")->assertForbidden();
    $this->actingAs($this->son)->get('http://mostkbal.test/dashboard')->assertForbidden();
});

it('falls back to SMS for the code when WhatsApp is not connected', function (): void {
    config([
        'services.whatsapp.access_token' => null,
        'services.sms.username' => 'u', 'services.sms.password' => 'p', 'services.sms.sender' => 'Mostkbal',
    ]);
    Http::fake(['smsmisr.com/*' => Http::response(['code' => '1901', 'SMSID' => 1])]);

    $this->post('http://mostkbal.test/portal/login', ['phone' => '01011111111']);

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'smsmisr.com') && str_contains($request['message'], 'رمز التحقق'));
    expect(Cache::has(SendLoginCode::cacheKey($this->father)))->toBeTrue();
});
