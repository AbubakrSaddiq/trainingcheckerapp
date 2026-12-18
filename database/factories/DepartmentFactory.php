<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Department> */
class DepartmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Research Lab Department '.fake()->unique()->numberBetween(1, 99999),
            'is_active' => true,
        ];
    }
}
