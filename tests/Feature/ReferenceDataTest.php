<?php

use App\Models\Department;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(RolesAndPermissionsSeeder::class));

function asAdministrator(): User
{
    $admin = User::factory()->create()->assignRole('System Administrator');
    test()->actingAs($admin);

    return $admin;
}

it('blocks users without reference data permission', function () {
    $user = User::factory()->create()->assignRole('Initiator');

    $this->actingAs($user)->get(route('reference-data.index'))->assertForbidden();
});

it('creates a department and records it in the audit log', function () {
    asAdministrator();

    Livewire::test('pages::reference-data.index')
        ->set('departmentName', 'Engineering')
        ->call('createDepartment')
        ->assertHasNoErrors();

    expect(Department::where('name', 'Engineering')->exists())->toBeTrue();
    $this->assertDatabaseHas('audit_logs', ['action' => 'department.created']);
});

it('rejects a department name that differs only by capital letters', function () {
    asAdministrator();
    Department::factory()->create(['name' => 'Engineering']);

    Livewire::test('pages::reference-data.index')
        ->set('departmentName', 'ENGINEERING')
        ->call('createDepartment')
        ->assertHasErrors('departmentName');
});

it('creates a unit inside a department', function () {
    asAdministrator();
    $department = Department::factory()->create();

    Livewire::test('pages::reference-data.index')
        ->set('unitDepartmentId', (string) $department->id)
        ->set('unitName', 'Workshop')
        ->call('createUnit')
        ->assertHasNoErrors();

    expect(Unit::where('department_id', $department->id)->where('name', 'Workshop')->exists())->toBeTrue();
});

it('does not allow units in an inactive department', function () {
    asAdministrator();
    $department = Department::factory()->create(['is_active' => false]);

    Livewire::test('pages::reference-data.index')
        ->set('unitDepartmentId', (string) $department->id)
        ->set('unitName', 'Workshop')
        ->call('createUnit')
        ->assertHasErrors('unitDepartmentId');
});

it('deactivates and reactivates a department', function () {
    asAdministrator();
    $department = Department::factory()->create();

    Livewire::test('pages::reference-data.index')->call('toggleDepartment', $department->id);
    expect($department->fresh()->is_active)->toBeFalse();

    Livewire::test('pages::reference-data.index')->call('toggleDepartment', $department->id);
    expect($department->fresh()->is_active)->toBeTrue();
});
