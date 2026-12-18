<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Staff;
use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Fake data for development only. The department and unit names are
 * placeholders, NOT the real NASENI structure (still to be confirmed).
 */
class StaffTestDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['A', 'B', 'C'] as $letter) {
            $department = Department::firstOrCreate(['name' => "Research lab Department {$letter}"]);

            foreach ([1, 2] as $number) {
                $unit = Unit::firstOrCreate([
                    'department_id' => $department->id,
                    'name' => "Safety and environment Unit {$letter}{$number}",
                ]);

                Staff::factory()->count(5)->create([
                    'department_id' => $department->id,
                    'unit_id' => $unit->id,
                ]);
            }
        }

        Staff::factory()->count(3)->inactive()->create([
            'department_id' => Department::first()->id,
        ]);
    }
}
