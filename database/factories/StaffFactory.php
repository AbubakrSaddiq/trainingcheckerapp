<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Staff;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Staff> */
class StaffFactory extends Factory
{
    public function definition(): array
    {
        return [
            'staff_id' => 'NAS/PS'.fake()->unique()->numerify('####'),
            'surname' => fake()->lastName(),
            'first_name' => fake()->firstName(),
            'other_names' => null,
            'gender' => fake()->randomElement(config('staff.genders')),
            'designation' => fake()->jobTitle(),
            'grade_level' => (string) fake()->numberBetween(7, 17),
            'department_id' => Department::factory(),
            'unit_id' => null,
            'employment_status' => 'active',
            'official_email' => fake()->unique()->userName().'@naseni.gov.ng',
            'phone_number' => fake()->numerify('080########'),
        ];
    }

    public function inactive(): static
    {
        return $this->state(['employment_status' => 'inactive']);
    }
}
