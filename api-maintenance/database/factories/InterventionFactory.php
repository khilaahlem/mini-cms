<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class InterventionFactory extends Factory
{
    public function definition(): array
    {
        $reportedAt = fake()->dateTimeBetween('-3 months', 'now');
        $isUrgent = fake()->boolean(25);
        $status = fake()->randomElement(['open', 'in_progress', 'resolved', 'closed']);

        return [
            'user_id' => User::factory(),
            'equipment_id' => Equipment::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'priority' => fake()->randomElement(['low', 'medium', 'high']),
            'status' => $status,
            'estimated_cost' => fake()->numberBetween(0, 5000),
            'reported_at' => $reportedAt,
            'resolved_at' => in_array($status, ['resolved', 'closed'], true)
                ? fake()->dateTimeBetween($reportedAt, 'now')
                : null,
            'is_urgent' => $isUrgent,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'open',
            'resolved_at' => null,
        ]);
    }

    public function urgent(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_urgent' => true,
            'priority' => 'high',
        ]);
    }
}
