<?php

use App\Models\Staff;
use App\Models\User;
use App\Services\AuditLogger;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(RolesAndPermissionsSeeder::class));

it('shows the profile to all three roles', function (string $role) {
    $staff = Staff::factory()->create(['surname' => 'Adeyemi', 'staff_id' => 'NAS/PS/0042']);

    $this->actingAs(User::factory()->create()->assignRole($role))
        ->get(route('staff.show', $staff))
        ->assertOk()
        ->assertSee('Adeyemi')
        ->assertSee('NAS/PS/0042');
})->with(['System Administrator', 'Initiator', 'HR Reviewer']);

it('blocks users with no role and returns 404 for unknown staff', function () {
    $staff = Staff::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('staff.show', $staff))->assertForbidden();

    $this->actingAs($user->assignRole('Initiator'))->get(route('staff.show', 999999))->assertNotFound();
});

it('shows recent changes to administrators only', function () {
    $staff = Staff::factory()->create();
    app(AuditLogger::class)->log('staff.updated', $staff);

    $this->actingAs(User::factory()->create()->assignRole('Initiator'))
        ->get(route('staff.show', $staff))
        ->assertDontSee('Recent changes');

    $this->actingAs(User::factory()->create()->assignRole('System Administrator'))
        ->get(route('staff.show', $staff))
        ->assertSee('Recent changes')
        ->assertSee('staff.updated');
});

it('shows the edit button only to users who can edit', function () {
    $staff = Staff::factory()->create();

    $this->actingAs(User::factory()->create()->assignRole('HR Reviewer'))
        ->get(route('staff.show', $staff))
        ->assertDontSee(route('staff.edit', $staff->id));

    $this->actingAs(User::factory()->create()->assignRole('Initiator'))
        ->get(route('staff.show', $staff))
        ->assertSee(route('staff.edit', $staff->id));
});
