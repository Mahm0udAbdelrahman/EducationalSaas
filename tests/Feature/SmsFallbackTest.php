<?php

use App\Actions\Finance\CollectPayment;
use App\Enums\GuardianMessageStatus;
use App\Enums\MessageChannel;
use App\Enums\PaymentMethod;
use App\Models\Charge;
use App\Models\Guardian;
use App\Models\GuardianMessage;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    enterTenant(['name' => 'سنتر المستقبل']);

    config([
        'services.whatsapp.phone_number_id' => '1001',
        'services.whatsapp.access_token' => 'platform-token',
        'services.sms.username' => 'center-user',
        'services.sms.password' => 'secret',
        'services.sms.sender' => 'Mostkbal',
    ]);

    $this->whatsAppResponse = Http::response(['messages' => [['id' => 'wamid.OK']]]);
    $this->smsResponse = Http::response(['code' => '1901', 'SMSID' => 7788]);
    Http::fake([
        'graph.facebook.com/*' => fn () => $this->whatsAppResponse,
        'smsmisr.com/*' => fn () => $this->smsResponse,
    ]);

    $this->owner = User::factory()->owner()->create();
    $this->student = Student::factory()->withProfile()->create(['name' => 'أحمد سامي']);
    $this->student->guardians()->attach(Guardian::factory()->create(['phone' => '01011111111']), ['relationship' => 'father']);
    Charge::factory()->for($this->student, 'student')->create(['amount' => 300]);
});

function collectPayment(): void
{
    app(CollectPayment::class)->handle(test()->student, '100', PaymentMethod::Cash, test()->owner);
}

it('sends on WhatsApp without touching SMS when WhatsApp delivers', function (): void {
    collectPayment();

    expect(GuardianMessage::query()->sole())->channel->toBe(MessageChannel::WhatsApp)->status->toBe(GuardianMessageStatus::Sent);
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'smsmisr.com'));
});

it('falls back to SMS when WhatsApp rejects the number', function (): void {
    $this->whatsAppResponse = Http::response(['error' => ['message' => 'Recipient is not a valid WhatsApp user']], 400);

    collectPayment();

    expect(GuardianMessage::query()->sole())
        ->channel->toBe(MessageChannel::Sms)
        ->status->toBe(GuardianMessageStatus::Sent)
        ->provider_message_id->toBe('7788');

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'smsmisr.com')
        && $request['mobile'] === '201011111111'
        && $request['sender'] === 'Mostkbal'
        && str_contains($request['message'], 'تم استلام 100.00 ج.م من الطالب أحمد سامي'));
});

it('sends by SMS alone when WhatsApp is not connected', function (): void {
    config(['services.whatsapp.access_token' => null]);

    collectPayment();

    expect(GuardianMessage::query()->sole())->channel->toBe(MessageChannel::Sms)->status->toBe(GuardianMessageStatus::Sent);
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'graph.facebook.com'));
});

it('records both reasons when WhatsApp and SMS both reject the message', function (): void {
    $this->whatsAppResponse = Http::response(['error' => ['message' => 'Recipient is not a valid WhatsApp user']], 400);
    $this->smsResponse = Http::response(['code' => '1905']);

    collectPayment();

    expect(GuardianMessage::query()->sole())
        ->status->toBe(GuardianMessageStatus::Failed)
        ->error->toBe('Recipient is not a valid WhatsApp user — SMS Misr 1905: invalid mobile number');
});
