<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Usuarios de prueba (1 Admin + 2 Members)
        $admin = User::factory()->admin()->create([
            'name' => 'Andrés Admin',
            'email' => 'admin@taskflow.com.co',
            'password' => Hash::make('Password123!'),
        ]);

        $member1 = User::factory()->create([
            'name' => 'Carlos Desarrollador',
            'email' => 'carlos@taskflow.com.co',
            'password' => Hash::make('Password123!'),
        ]);

        $member2 = User::factory()->create([
            'name' => 'Laura Diseñadora',
            'email' => 'laura@taskflow.com.co',
            'password' => Hash::make('Password123!'),
        ]);

        $members = [$member1, $member2];

        // 2. Proyectos (2 activos + 1 archivado)
        $project1 = Project::factory()->create([
            'name' => 'Plataforma Web TaskFlow v2.0',
            'description' => 'Migración de arquitectura monolítica hacia API REST en Laravel y frontend en Vue 3.',
            'status' => 'activo',
            'owner_id' => $admin->id,
        ]);

        $project2 = Project::factory()->create([
            'name' => 'App Móvil Logística',
            'description' => 'Aplicación de seguimiento de entregas en tiempo real y notificaciones push.',
            'status' => 'activo',
            'owner_id' => $admin->id,
        ]);

        $project3 = Project::factory()->create([
            'name' => 'Portal Interno Legacy',
            'description' => 'Sistema anterior de reportes operativos (archivado tras migración).',
            'status' => 'archivado',
            'owner_id' => $admin->id,
        ]);

        // 3. Tareas realistas (12 tareas distribuidas en estados, prioridades y vencimientos)
        $taskDefinitions = [
            ['project' => $project1, 'title' => 'Configurar autenticación JWT y refresh tokens', 'status' => 'completada', 'priority' => 'crítica', 'due' => '+1 days', 'assignee' => $member1],
            ['project' => $project1, 'title' => 'Diseñar tablero Kanban responsive en Tailwind', 'status' => 'en_revision', 'priority' => 'alta', 'due' => '+2 days', 'assignee' => $member2],
            ['project' => $project1, 'title' => 'Implementar colas asíncronas para auditoría', 'status' => 'en_progreso', 'priority' => 'alta', 'due' => '+3 days', 'assignee' => $member1],
            ['project' => $project1, 'title' => 'Crear componentes base reutilizables en Vue 3', 'status' => 'en_progreso', 'priority' => 'media', 'due' => '+4 days', 'assignee' => $member2],
            ['project' => $project1, 'title' => 'Documentar endpoints de la API en README', 'status' => 'pendiente', 'priority' => 'baja', 'due' => '+7 days', 'assignee' => $member1],
            ['project' => $project1, 'title' => 'Optimizar índices compuestos en MariaDB', 'status' => 'pendiente', 'priority' => 'media', 'due' => '+5 days', 'assignee' => $member1],
            ['project' => $project2, 'title' => 'Maquetar pantalla de detalle de envíos', 'status' => 'en_progreso', 'priority' => 'alta', 'due' => '+2 days', 'assignee' => $member2],
            ['project' => $project2, 'title' => 'Validar reglas de negocio en Form Requests', 'status' => 'en_revision', 'priority' => 'crítica', 'due' => '+1 days', 'assignee' => $member1],
            ['project' => $project2, 'title' => 'Integrar pruebas automatizadas de permisos', 'status' => 'pendiente', 'priority' => 'alta', 'due' => '+6 days', 'assignee' => $member1],
            ['project' => $project2, 'title' => 'Definir paleta de colores y modo oscuro', 'status' => 'completada', 'priority' => 'baja', 'due' => '-1 days', 'assignee' => $member2],
            ['project' => $project3, 'title' => 'Respaldar histórico de métricas 2025', 'status' => 'completada', 'priority' => 'media', 'due' => '-10 days', 'assignee' => $member1],
            ['project' => $project3, 'title' => 'Depurar registros huérfanos pre-migración', 'status' => 'pendiente', 'priority' => 'baja', 'due' => '+10 days', 'assignee' => $member2],
        ];

        foreach ($taskDefinitions as $def) {
            $task = Task::factory()->create([
                'project_id' => $def['project']->id,
                'title' => $def['title'],
                'status' => $def['status'],
                'priority' => $def['priority'],
                'assigned_to' => $def['assignee']->id,
                'due_date' => now()->modify($def['due'])->format('Y-m-d'),
                'completed_at' => $def['status'] === 'completada' ? now() : null,
            ]);

            // Comentario inicial en cada tarea
            Comment::factory()->create([
                'task_id' => $task->id,
                'user_id' => $admin->id,
                'body' => 'Priorizar esta entrega según el cronograma del sprint actual.',
            ]);

            // Si la tarea ya avanzó de 'pendiente', registramos un log inicial realista
            if ($def['status'] !== 'pendiente') {
                ActivityLog::create([
                    'task_id' => $task->id,
                    'user_id' => $def['assignee']->id,
                    'from_status' => 'pendiente',
                    'to_status' => $def['status'],
                    'description' => "Estado actualizado de 'pendiente' a '{$def['status']}'",
                ]);
            }
        }
    }
}
