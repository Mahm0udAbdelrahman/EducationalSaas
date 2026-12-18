<?php

use App\Enums\Permission;
use App\Models\Student;
use App\Models\User;

beforeEach(function (): void {
    enterTenant();

    $this->student = Student::factory()->withProfile()->create(['name' => 'أحمد محمد']);
});

function cardsUrl(array $ids): string
{
    return 'http://mostkbal.test/print/student-cards?'.http_build_query(['ids' => $ids]);
}

it('prints the cards of the chosen students with their QR code', function (): void {
    $notChosen = Student::factory()->withProfile()->create(['name' => 'طالب تاني']);

    $this->actingAs(User::factory()->owner()->create())
        ->get(cardsUrl([$this->student->id]))
        ->assertOk()
        ->assertSee('أحمد محمد')
        ->assertSee($this->student->profile->code)
        ->assertSee('data:image/svg+xml;base64,', escape: false)
        ->assertDontSee('طالب تاني');
});

it('sends guests to the dashboard login', function (): void {
    $this->get(cardsUrl([$this->student->id]))->assertRedirect('http://mostkbal.test/dashboard/login');
});

it('refuses staff who cannot see students', function (): void {
    $this->actingAs(User::factory()->assistant()->withPermissions(Permission::TakeAttendance)->create())
        ->get(cardsUrl([$this->student->id]))
        ->assertForbidden();
});

it('needs at least one student', function (): void {
    $this->actingAs(User::factory()->owner()->create())
        ->get('http://mostkbal.test/print/student-cards')
        ->assertSessionHasErrors('ids');
});
