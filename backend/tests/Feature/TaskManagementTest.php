<?php

namespace Tests\Feature;

use App\Events\TaskStatusChanged;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function authHeadersFor(User $user): array
    {
        $token = auth('api')->login($user);

        return [
            'Authorization' => "Bearer {$token}",
            'Accept' => 'application/json',
        ];
    }

    public function test_un_usuario_puede_autenticarse_con_jwt(): void
    {
        $user = User::factory()->create([
            'email' => 'tester@taskflow.com.co',
            'password' => bcrypt('Password123!'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'tester@taskflow.com.co',
            'password' => 'Password123!',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'expires_in',
                'user' => ['id', 'name', 'email', 'role'],
            ]);
    }

    public function test_solo_un_admin_puede_crear_proyectos_y_tareas(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $admin->id]);

        // Un member recibe 403 Forbidden al intentar crear una tarea
        $this->withHeaders($this->authHeadersFor($member))
            ->postJson('/api/tasks', [
                'title' => 'Tarea no autorizada',
                'priority' => 'media',
                'project_id' => $project->id,
            ])
            ->assertForbidden();

        // Un admin crea la tarea exitosamente (201 Created)
        $this->withHeaders($this->authHeadersFor($admin))
            ->postJson('/api/tasks', [
                'title' => 'Implementar pruebas unitarias',
                'priority' => 'alta',
                'project_id' => $project->id,
                'assigned_to' => $member->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Implementar pruebas unitarias');
    }

    public function test_transicion_valida_de_estado_dispara_evento_y_registra_actividad(): void
    {
        Event::fake([TaskStatusChanged::class]);

        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $admin->id]);
        $task = Task::factory()->create([
            'project_id' => $project->id,
            'assigned_to' => $member->id,
            'status' => Task::STATUS_PENDIENTE,
        ]);

        $response = $this->withHeaders($this->authHeadersFor($member))
            ->patchJson("/api/tasks/{$task->id}/status", [
                'status' => Task::STATUS_EN_PROGRESO,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', Task::STATUS_EN_PROGRESO);

        Event::assertDispatched(TaskStatusChanged::class, function (TaskStatusChanged $event) use ($task, $member) {
            return $event->task->id === $task->id
                && $event->changedBy->id === $member->id
                && $event->fromStatus === Task::STATUS_PENDIENTE
                && $event->toStatus === Task::STATUS_EN_PROGRESO;
        });
    }

    public function test_bloquea_transicion_invalida_de_pendiente_a_completada(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $admin->id]);
        $task = Task::factory()->create([
            'project_id' => $project->id,
            'assigned_to' => $member->id,
            'status' => Task::STATUS_PENDIENTE,
        ]);

        $response = $this->withHeaders($this->authHeadersFor($member))
            ->patchJson("/api/tasks/{$task->id}/status", [
                'status' => Task::STATUS_COMPLETADA,
            ]);

        $response->assertUnprocessable()
            ->assertJsonStructure(['message', 'allowed_next_statuses']);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => Task::STATUS_PENDIENTE,
        ]);
    }

    public function test_un_member_no_puede_cambiar_estado_de_tarea_ajena(): void
    {
        $admin = User::factory()->admin()->create();
        $ownerMember = User::factory()->create();
        $otherMember = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $admin->id]);
        $task = Task::factory()->create([
            'project_id' => $project->id,
            'assigned_to' => $ownerMember->id,
            'status' => Task::STATUS_PENDIENTE,
        ]);

        $this->withHeaders($this->authHeadersFor($otherMember))
            ->patchJson("/api/tasks/{$task->id}/status", [
                'status' => Task::STATUS_EN_PROGRESO,
            ])
            ->assertForbidden();
    }

    public function test_usuario_asignado_puede_agregar_comentarios_a_su_tarea(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $admin->id]);
        $task = Task::factory()->create([
            'project_id' => $project->id,
            'assigned_to' => $member->id,
        ]);

        $this->withHeaders($this->authHeadersFor($member))
            ->postJson("/api/tasks/{$task->id}/comments", [
                'body' => 'Avance del 50% completado en el endpoint.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.body', 'Avance del 50% completado en el endpoint.');
    }

    public function test_validaciones_retornan_mensajes_en_espanol(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->withHeaders($this->authHeadersFor($admin))
            ->postJson('/api/projects', [
                'name' => '',
            ]);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'El nombre del proyecto es obligatorio.');
    }
}
