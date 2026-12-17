<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(RolesAndPermissionsSeeder::class));

it('blocks users who are not administrators', function () {
    $user = User::factory()->create()->assignRole('Initiator');

    $this->actingAs($user)->get(route('users.index'))->assertForbidden();
});

it('lets an administrator create a user', function () {
    Notification::fake();
    $this->actingAs(User::factory()->create()->assignRole('System Administrator'));

    Livewire::test('pages::users.index')
        ->set('name', 'Test Officer')
        ->set('email', 'officer@example.com')
        ->set('role', 'Initiator')
        ->call('createUser')
        ->assertHasNoErrors();

    $created = User::where('email', 'officer@example.com')->firstOrFail();

    expect($created->hasRole('Initiator'))->toBeTrue();
    Notification::assertSentTo($created, ResetPassword::class);
    $this->assertDatabaseHas('audit_logs', ['action' => 'user.created']);
});

it('lets an administrator deactivate another user', function () {
    $this->actingAs(User::factory()->create()->assignRole('System Administrator'));
    $other = User::factory()->create();

    Livewire::test('pages::users.index')->call('toggleActive', $other->id);

    expect((bool) $other->fresh()->is_active)->toBeFalse();
});
