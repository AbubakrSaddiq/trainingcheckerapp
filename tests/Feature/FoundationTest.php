<?php

use App\Models\User;
use App\Services\AuditLogger;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(RolesAndPermissionsSeeder::class));

it('does not give the system administrator approval rights', function () {
    $admin = User::factory()->create()->assignRole('System Administrator');

    expect($admin->can('training.approve'))->toBeFalse();
});

it('logs out a deactivated user', function () {
    $user = User::factory()->create();
    $user->forceFill(['is_active' => false])->save();

    $this->actingAs($user)->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
});

it('keeps audit logs append-only', function () {
    $log = app(AuditLogger::class)->log('test.action');

    DB::table('audit_logs')->where('id', $log->id)->delete();
})->throws(QueryException::class, 'append-only');
