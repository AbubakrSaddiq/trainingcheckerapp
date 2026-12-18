<?php

use App\Models\Department;
use App\Models\Staff;
use App\Models\Unit;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('stores the staff id trimmed and in capitals', function () {
    $staff = Staff::factory()->create(['staff_id' => '  nas/ps/0042 ']);

    expect($staff->fresh()->staff_id)->toBe('NAS/PS/0042');
});

it('rejects a duplicate staff id, however it is typed', function () {
    Staff::factory()->create(['staff_id' => 'NAS/PS/0042']);

    Staff::factory()->create(['staff_id' => 'nas/ps/0042']);
})->throws(QueryException::class);

it('rejects a unit that belongs to a different department', function () {
    $departmentA = Department::factory()->create();
    $departmentB = Department::factory()->create();
    $unitOfB = Unit::factory()->for($departmentB)->create();

    Staff::factory()->create([
        'department_id' => $departmentA->id,
        'unit_id' => $unitOfB->id,
    ]);
})->throws(QueryException::class);

it('accepts a unit from the same department', function () {
    $department = Department::factory()->create();
    $unit = Unit::factory()->for($department)->create();

    $staff = Staff::factory()->create([
        'department_id' => $department->id,
        'unit_id' => $unit->id,
    ]);

    expect($staff->unit->is($unit))->toBeTrue();
});
