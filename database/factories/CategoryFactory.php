<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->word()) . ' ' . fake()->numberBetween(1, 999),
            'description' => fake()->sentence(),
            'icon' => 'tag',
            'color_code' => fake()->hexColor(),
            'default_priority' => fake()->randomElement(['high', 'medium', 'low']),
            'is_active' => true,
        ];
    }
}