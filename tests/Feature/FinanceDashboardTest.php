<?php

use App\Actions\Finance\CollectPayment;
use App\Enums\PaymentMethod;
use App\Enums\Permission;
use App\Filament\Dashboard\Pages\RevenueReport;
use App\Filament\Dashboard\Resources\Payments\Pages\ManagePayments;
use App\Filament\Dashboard\Resources\Students\Pages\EditStudent;
use App\Filament\Dashboard\Resources\StudyGroups\Pages\EditStudyGroup;
use App\Filament\Dashboard\Resources\StudyGroups\RelationManagers\StudentsRelationManager;
use App\Models\Charge;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\User;
use Filament\Actions\Testing\TestAction;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    enterTenant();

    $this->student = Student::factory()->withProfile()->create();
    $this->charges = Charge::factory()->for($this->student, 'student')->count(2)
        ->sequence(['period' => '2026-11-01', 'amount' => 200], ['period' => '2026-12-01', 'amount' => 300])
        ->create();
});

it('collects a payment from the receipts page for the chosen charges', function (): void {
    $this->actingAs($cashier = User::factory()->assistant()->withPermissions(Permission::CollectPayments)->create());

    livewire(ManagePayments::class)
        ->callAction('collectPayment', [
            'student_id' => $this->student->id,
            'charge_ids' => [$this->charges[1]->id],
            'amount' => '120',
            'method' => PaymentMethod::VodafoneCash->value,
        ])
        ->assertHasNoActionErrors()
        ->assertNotified();

    expect(Payment::query()->sole())
        ->amount->toBe('120.00')
        ->method->toBe(PaymentMethod::VodafoneCash)
        ->received_by->toBe($cashier->id)
        ->and($this->charges[1]->refresh()->paid_amount)->toBe('120.00')
        ->and($this->charges[0]->refresh()->paid_amount)->toBe('0.00');
});

it('offers everything the student owes when collecting from their page', function (): void {
    $this->actingAs(User::factory()->owner()->create());

    livewire(EditStudent::class, ['record' => $this->student->getRouteKey()])
        ->mountAction('collectPayment')
        ->assertSchemaStateSet(['charge_ids' => $this->charges->modelKeys(), 'amount' => '500.00'])
        ->setActionData(['amount' => '600'])
        ->callMountedAction()
        ->assertNotified('المبلغ أكبر من المتبقي (500.00 ج.م).');

    expect(Payment::query()->exists())->toBeFalse();
});

it('lets only finance managers void receipts and see revenue', function (): void {
    $payment = Payment::factory()->for($this->student, 'student')->create();
    $this->actingAs(User::factory()->assistant()->withPermissions(Permission::CollectPayments)->create());

    livewire(ManagePayments::class)
        ->assertActionHidden(TestAction::make('void')->table($payment));

    $this->get('http://mostkbal.test/dashboard/revenue')->assertForbidden();
});

it('shows the revenue report to finance managers', function (): void {
    $this->actingAs($owner = User::factory()->owner()->create());
    app(CollectPayment::class)->handle($this->student, '200', PaymentMethod::Cash, $owner);

    livewire(RevenueReport::class)
        ->assertOk()
        ->assertSee($this->charges[0]->studyGroup->teacher->name)
        ->assertDontSee($this->charges[1]->studyGroup->teacher->name);
});

it('keeps finance out of reach of staff without finance permissions', function (): void {
    $this->actingAs(User::factory()->assistant()->withPermissions(Permission::ManageStudents)->create());

    $this->get('http://mostkbal.test/dashboard/receipts')->assertForbidden();
    $this->get('http://mostkbal.test/dashboard/charges')->assertForbidden();
});

it('prints a receipt only for staff who may see payments', function (array $permissions, int $status): void {
    $payment = Payment::factory()->for($this->student, 'student')->create(['receipt_number' => 7]);
    $this->actingAs(User::factory()->assistant()->withPermissions(...$permissions)->create());

    $response = $this->get("http://mostkbal.test/print/receipts/{$payment->id}")->assertStatus($status);

    if ($status === 200) {
        $response->assertSee('#7')->assertSee($this->student->name);
    }
})->with([
    'cashier' => [[Permission::CollectPayments], 200],
    'no finance permission' => [[Permission::ManageStudents], 403],
]);

it('sets a student discount within a group', function (): void {
    $group = StudyGroup::factory()->create();
    $group->students()->attach($this->student, ['enrolled_at' => now()]);
    $this->actingAs(User::factory()->owner()->create());

    livewire(StudentsRelationManager::class, ['ownerRecord' => $group, 'pageClass' => EditStudyGroup::class])
        ->callAction(TestAction::make('discount')->table($this->student), ['discount_percentage' => 40])
        ->assertHasNoActionErrors();

    expect($group->students()->sole()->pivot->discount_percentage)->toBe(40);
});

it('does not delete a student with financial history', function (): void {
    $owner = User::factory()->owner()->create();

    expect($owner->can('delete', $this->student))->toBeFalse()
        ->and($owner->can('delete', Student::factory()->create()))->toBeTrue();
});

it('keeps the revenue report for a few minutes and recalculates it on refresh', function (): void {
    $this->actingAs($owner = User::factory()->owner()->create());
    $teacher = $this->charges[0]->studyGroup->teacher->name;

    livewire(RevenueReport::class)->assertDontSee($teacher);

    app(CollectPayment::class)->handle($this->student, '200', PaymentMethod::Cash, $owner);

    livewire(RevenueReport::class)
        ->assertDontSee($teacher)
        ->callAction('refreshReports')
        ->assertSee($teacher);
});
