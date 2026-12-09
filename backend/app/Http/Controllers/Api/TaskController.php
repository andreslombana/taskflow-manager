<?php

namespace App\Http\Controllers\Api;

use App\Events\TaskStatusChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Requests\Task\UpdateTaskStatusRequest;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tasks = $this->filteredQuery($request)
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return response()->json($tasks);
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        Gate::authorize('create', Task::class);

        $data = $request->validated();
        $data['status'] = $data['status'] ?? Task::STATUS_PENDIENTE;
        $data['completed_at'] = $data['status'] === Task::STATUS_COMPLETADA ? now() : null;

        $task = Task::create($data);

        return response()->json([
            'message' => 'Tarea creada correctamente.',
            'data' => $task->load(['project:id,name,status', 'assignee:id,name,email,role']),
        ], 201);
    }

    public function show(Task $task): JsonResponse
    {
        $task->load([
            'project:id,name,status',
            'assignee:id,name,email,role',
            'comments' => fn ($q) => $q->with('user:id,name,email,role')->latest(),
            'activityLogs' => fn ($q) => $q->with('user:id,name,email,role')->latest(),
        ]);

        return response()->json([
            'data' => $task,
        ]);
    }

    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        Gate::authorize('update', $task);

        $user = auth('api')->user();
        $data = $request->validated();

        // Un miembro solo edita detalles operativos de su tarea, no reasigna responsables
        if (! $user->isAdmin()) {
            unset($data['assigned_to']);
        }

        $task->update($data);

        return response()->json([
            'message' => 'Tarea actualizada correctamente.',
            'data' => $task->fresh(['project:id,name,status', 'assignee:id,name,email,role']),
        ]);
    }

    public function updateStatus(UpdateTaskStatusRequest $request, Task $task): JsonResponse
    {
        Gate::authorize('changeStatus', $task);

        $newStatus = $request->validated('status');
        $previousStatus = $task->status;

        if (! $task->canTransitionTo($newStatus)) {
            $allowed = implode(', ', $task->allowedNextStatuses());

            return response()->json([
                'message' => "Transición de estado no permitida: no se puede pasar de '{$previousStatus}' a '{$newStatus}'. Transiciones válidas: [{$allowed}].",
                'allowed_next_statuses' => $task->allowedNextStatuses(),
            ], 422);
        }

        $task->update([
            'status' => $newStatus,
            'completed_at' => $newStatus === Task::STATUS_COMPLETADA ? now() : null,
        ]);

        TaskStatusChanged::dispatch($task, auth('api')->user(), $previousStatus, $newStatus);

        return response()->json([
            'message' => 'Estado de la tarea actualizado correctamente.',
            'data' => $task->fresh(['project:id,name,status', 'assignee:id,name,email,role']),
        ]);
    }

    public function destroy(Task $task): JsonResponse
    {
        Gate::authorize('delete', $task);

        $task->delete();

        return response()->json([
            'message' => 'Tarea eliminada correctamente.',
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $tasks = $this->filteredQuery($request)->latest()->get();

        return response()->streamDownload(function () use ($tasks): void {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 para que Excel abra tildes correctamente
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['ID', 'Título', 'Estado', 'Prioridad', 'Proyecto', 'Asignado a', 'Fecha límite', 'Completada el']);

            foreach ($tasks as $task) {
                fputcsv($handle, [
                    $task->id,
                    $task->title,
                    $task->status,
                    $task->priority,
                    $task->project?->name ?? 'N/A',
                    $task->assignee?->name ?? 'Sin asignar',
                    $task->due_date?->format('Y-m-d') ?? 'Sin fecha',
                    $task->completed_at?->format('Y-m-d H:i') ?? '',
                ]);
            }

            fclose($handle);
        }, 'tareas-taskflow-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function filteredQuery(Request $request): Builder
    {
        return Task::query()
            ->with(['project:id,name,status', 'assignee:id,name,email,role'])
            ->withCount('comments')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->string('priority')))
            ->when($request->filled('project_id'), fn ($q) => $q->where('project_id', $request->integer('project_id')))
            ->when($request->filled('assigned_to'), fn ($q) => $q->where('assigned_to', $request->integer('assigned_to')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->string('search') . '%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $term)->orWhere('description', 'like', $term));
            });
    }
}
