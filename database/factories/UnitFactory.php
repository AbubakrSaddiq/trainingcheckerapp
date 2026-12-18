<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Unit> */
class UnitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'name' => 'Safety and Environment Unit '.fake()->unique()->numberBetween(1, 99999),
            'is_active' => true,
        ];
    }
}
