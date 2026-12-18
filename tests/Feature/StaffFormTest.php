<?php

use App\Models\Department;
use App\Models\Staff;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->actingAs(User::factory()->create()->assignRole('Initiator'));
});

function fillStaffForm($component, Department $department, array $overrides = [])
{
    $values = array_merge([
        'staffId' => 'NAS/PS/0042',
        'surname' => 'Adeyemi',
        'firstName' => 'Funke',
        'gender' => 'Female',
        'designation' => 'Engineer',
        'gradeLevel' => '9',
        'departmentId' => (string) $department->id,
    ], $overrides);

    foreach ($values as $field => $value) {
        $component->set($field, $value);
    }

    return $component;
}

it('only lets roles with permission open the form', function (string $role, bool $allowed) {
    $this->actingAs(User::factory()->create()->assignRole($role));

    $response = $this->get(route('staff.create'));

    $allowed ? $response->assertOk() : $response->assertForbidden();
})->with([
    ['Initiator', true],
    ['HR Reviewer', false],
    ['System Administrator', false],
]);

it('creates a staff member and writes an audit entry', function () {
    $department = Department::factory()->create();

    fillStaffForm(Livewire::test('pages::staff.form'), $department, ['officialEmail' => 'Funke@Example.com'])
        ->call('save')
        ->assertHasNoErrors();

    $staff = Staff::where('staff_id', 'NAS/PS/0042')->firstOrFail();
    expect($staff->employment_status)->toBe('active')
        ->and($staff->official_email)->toBe('funke@example.com');
    $this->assertDatabaseHas('audit_logs', ['action' => 'staff.created']);
});

it('rejects a staff id in the wrong format', function (string $badId) {
    $department = Department::factory()->create();

    fillStaffForm(Livewire::test('pages::staff.form'), $department, ['staffId' => $badId])
        ->call('save')
        ->assertHasErrors('staffId');
})->with(['NAS/0042', 'NAS/PS/42', 'NAS/PS/ABCD', 'XYZ/PS/0042']);

it('rejects a duplicate staff id however it is typed', function () {
    Staff::factory()->create(['staff_id' => 'NAS/PS/0042']);
    $department = Department::factory()->create();

    fillStaffForm(Livewire::test('pages::staff.form'), $department, ['staffId' => ' nas/ps/0042 '])
        ->call('save')
        ->assertHasErrors('staffId');
});

it('rejects a unit from another department', function () {
    $department = Department::factory()->create();
    $otherUnit = Unit::factory()->create();

    fillStaffForm(Livewire::test('pages::staff.form'), $department, ['unitId' => (string) $otherUnit->id])
        ->call('save')
        ->assertHasErrors('unitId');
});

it('rejects an inactive department for a new staff member', function () {
    $department = Department::factory()->create(['is_active' => false]);

    fillStaffForm(Livewire::test('pages::staff.form'), $department)
        ->call('save')
        ->assertHasErrors('departmentId');
});

it('records only the changed fields when editing', function () {
    $staff = Staff::factory()->create(['designation' => 'Engineer', 'grade_level' => '9']);

    Livewire::test('pages::staff.form', ['staffId' => $staff->id])
        ->set('designation', 'Senior Engineer')
        ->call('save')
        ->assertHasNoErrors();

    expect($staff->fresh()->designation)->toBe('Senior Engineer');

    $log = DB::table('audit_logs')->where('action', 'staff.updated')->first();
    expect(json_decode($log->old_values, true))->toBe(['designation' => 'Engineer'])
        ->and(json_decode($log->new_values, true))->toBe(['designation' => 'Senior Engineer']);
});

it('never changes the staff id when editing', function () {
    $staff = Staff::factory()->create(['staff_id' => 'NAS/PS/0001']);

    Livewire::test('pages::staff.form', ['staffId' => $staff->id])
        ->set('staffId', 'NAS/PS/9999')
        ->call('save');

    expect($staff->fresh()->staff_id)->toBe('NAS/PS/0001');
});

it('deactivates and reactivates a staff member with audit entries', function () {
    $staff = Staff::factory()->create();

    $component = Livewire::test('pages::staff.form', ['staffId' => $staff->id]);

    $component->call('toggleStatus');
    expect($staff->fresh()->employment_status)->toBe('inactive');

    $component->call('toggleStatus');
    expect($staff->fresh()->employment_status)->toBe('active');

    $this->assertDatabaseHas('audit_logs', ['action' => 'staff.deactivated']);
    $this->assertDatabaseHas('audit_logs', ['action' => 'staff.activated']);
});
