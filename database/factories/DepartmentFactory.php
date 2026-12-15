<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class DepartmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true) . ' Department',
            'head_user_id' => null,
            'email' => fake()->unique()->companyEmail(),
            'sla_hours' => fake()->randomElement([24, 48, 72]),
        ];
    }
}