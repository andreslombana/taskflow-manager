<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    public function definition(): array
    {
        $status = fake()->randomElement(['pendiente', 'en_progreso', 'en_revision', 'completada']);

        return [
            'title' => ucfirst(fake('es_ES')->bs()),
            'description' => fake('es_ES')->paragraph(),
            'status' => $status,
            'priority' => fake()->randomElement(['baja', 'media', 'alta', 'crítica']),
            'project_id' => Project::factory(),
            'assigned_to' => User::factory(),
            'due_date' => fake()->dateTimeBetween('now', '+14 days')->format('Y-m-d'),
            'completed_at' => $status === 'completada' ? now() : null,
        ];
    }
}
