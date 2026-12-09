<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Proyecto ' . fake('es_ES')->words(3, true),
            'description' => fake('es_ES')->paragraph(),
            'status' => fake()->randomElement(['activo', 'activo', 'archivado']),
            'owner_id' => User::factory()->admin(),
        ];
    }
}
