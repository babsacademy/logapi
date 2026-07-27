<?php

namespace Database\Seeders;

use App\Models\Equipement;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Administrateur LogisTV',
            'email' => 'admin@logistv.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $agent = User::factory()->create([
            'name' => 'Agent LogisTV',
            'email' => 'agent@logistv.test',
            'password' => 'password',
            'role' => 'agent',
        ]);

        $equipements = [
            ['nom' => 'Camera Sony PXW-Z190', 'categorie' => 'Cameras', 'serial' => 'SN-2024-001', 'localisation' => 'Studio A', 'valeur' => 8500, 'notes' => 'Camera professionnelle 4K'],
            ['nom' => 'Micro HF Sennheiser EW 100', 'categorie' => 'Microphones', 'serial' => 'MIC-2024-014', 'localisation' => 'Magasin', 'valeur' => 650, 'notes' => null],
            ['nom' => 'Projecteur LED Aputure 300D', 'categorie' => 'Eclairage', 'serial' => 'LED-2024-008', 'localisation' => 'Atelier', 'valeur' => 1100, 'notes' => null],
        ];

        foreach ($equipements as $data) {
            Equipement::create([
                ...$data,
                'statut' => 'disponible',
                'created_by' => $agent->id,
                'updated_by' => $agent->id,
            ]);
        }
    }
}
