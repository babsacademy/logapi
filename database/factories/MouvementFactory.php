<?php

namespace Database\Factories;

use App\Models\Mouvement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mouvement>
 */
class MouvementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'agent' => fake()->name(),
            'projet' => fake()->words(3, true),
            'action' => fake()->randomElement(Mouvement::ACTIONS),
            'issue_type' => null,
            'urgency' => null,
            'note' => fake()->optional()->sentence(),
            'photo_path' => null,
            'occurred_at' => fake()->dateTimeBetween('-1 month'),
        ];
    }
}
