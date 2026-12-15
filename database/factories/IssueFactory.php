<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

class IssueFactory extends Factory
{
    public function definition(): array
    {
        $status  = fake()->randomElement(Issue::STATUSES);
        $created = Carbon::instance(fake()->dateTimeBetween('-60 days', 'now'));

        $resolvedAt = in_array($status, ['resolved', 'closed'])
            ? $created->copy()->addHours(fake()->numberBetween(2, 120))->min(now())
            : null;

        return [
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'category_id' => Category::factory(),
            'priority' => fake()->randomElement(Issue::PRIORITIES),
            'status' => $status,
            'location_building' => fake()->randomElement(['Block A', 'Block B', 'Block C', 'Library', 'Hostel A', 'Hostel B', 'Cafeteria']),
            'location_floor' => (string) fake()->numberBetween(0, 5),
            'location_room' => strtoupper(fake()->bothify('?-###')),
            'reporter_id' => User::factory(),
            'assigned_to' => null,
            'department_id' => null,
            'resolved_at' => $resolvedAt,
            'created_at' => $created,
            'updated_at' => $resolvedAt ?? $created,
        ];
    }

    public function submitted(): static
    {
        return $this->state(fn () => ['status' => 'submitted', 'resolved_at' => null]);
    }

    public function resolved(): static
    {
        return $this->state(fn () => ['status' => 'resolved', 'resolved_at' => now()]);
    }
}