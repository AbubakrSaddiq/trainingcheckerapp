<?php

use App\Models\Department;
use App\Models\Staff;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->actingAs(User::factory()->create()->assignRole('Initiator'));
});

it('blocks users with no role', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('staff.index'))
        ->assertForbidden();
});

it('lets each of the three roles open the staff list', function (string $role) {
    $this->actingAs(User::factory()->create()->assignRole($role))
        ->get(route('staff.index'))
        ->assertOk();
})->with(['System Administrator', 'Initiator', 'HR Reviewer']);

it('finds staff by staff id', function () {
    Staff::factory()->create(['staff_id' => 'NAS/1111', 'surname' => 'Adeyemi']);
    Staff::factory()->create(['staff_id' => 'NAS/2222', 'surname' => 'Bello']);

    Livewire::test('pages::staff.index')
        ->set('search', 'nas/1111')
        ->assertSee('Adeyemi')
        ->assertDontSee('Bello');
});

it('finds staff by parts of a name in any order', function () {
    Staff::factory()->create(['surname' => 'Adeyemi', 'first_name' => 'Funke']);
    Staff::factory()->create(['surname' => 'Bello', 'first_name' => 'Musa']);

    Livewire::test('pages::staff.index')
        ->set('search', 'funke adey')
        ->assertSee('Adeyemi')
        ->assertDontSee('Bello');
});

it('treats percent signs in the search as plain text', function () {
    Staff::factory()->create(['surname' => 'Adeyemi']);

    Livewire::test('pages::staff.index')
        ->set('search', '%')
        ->assertDontSee('Adeyemi');
});

it('filters by department and clears the unit when the department changes', function () {
    $a = Department::factory()->create();
    $b = Department::factory()->create();
    $unit = Unit::factory()->for($a)->create();
    Staff::factory()->create(['department_id' => $a->id, 'surname' => 'Alpha']);
    Staff::factory()->create(['department_id' => $b->id, 'surname' => 'Beta']);

    Livewire::test('pages::staff.index')
        ->set('unitId', (string) $unit->id)
        ->set('departmentId', (string) $b->id)
        ->assertSet('unitId', '')
        ->assertSee('Beta')
        ->assertDontSee('Alpha');
});

it('filters by grade level and employment status', function () {
    Staff::factory()->create(['surname' => 'Gradesix', 'grade_level' => '6']);
    Staff::factory()->create(['surname' => 'Gradenine', 'grade_level' => '9']);
    Staff::factory()->inactive()->create(['surname' => 'Retired', 'grade_level' => '9']);

    Livewire::test('pages::staff.index')
        ->set('gradeLevel', '9')
        ->set('status', 'active')
        ->assertSee('Gradenine')
        ->assertDontSee('Gradesix')
        ->assertDontSee('Retired');
});
