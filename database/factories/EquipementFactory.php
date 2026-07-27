<?php

namespace Database\Factories;

use App\Models\Equipement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipement>
 */
class EquipementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nom' => fake()->randomElement(['Caméra plateau', 'Micro HF', 'Projecteur LED', 'Mélangeur audio']),
            'categorie' => fake()->randomElement(['Cameras', 'Microphones', 'Eclairage', 'Audio']),
            'serial' => fake()->unique()->bothify('LOG-####-????'),
            'statut' => 'disponible',
            'localisation' => fake()->randomElement(['Studio A', 'Magasin', 'Régie', 'Atelier']),
            'valeur' => fake()->randomFloat(2, 0, 10000),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
