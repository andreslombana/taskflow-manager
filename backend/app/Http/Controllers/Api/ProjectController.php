<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $projects = Project::query()
            ->with('owner:id,name,email,role')
            ->withCount('tasks')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->string('search') . '%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->latest()
            ->paginate($request->integer('per_page', 10));

        return response()->json($projects);
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        Gate::authorize('create', Project::class);

        $project = Project::create([
            ...$request->validated(),
            'status' => $request->input('status', 'activo'),
            'owner_id' => auth('api')->id(),
        ]);

        return response()->json([
            'message' => 'Proyecto creado correctamente.',
            'data' => $project->load('owner:id,name,email,role'),
        ], 201);
    }

    public function show(Project $project): JsonResponse
    {
        $project->load([
            'owner:id,name,email,role',
            'tasks' => fn ($q) => $q->with('assignee:id,name,email,role')->latest(),
        ]);

        return response()->json([
            'data' => $project,
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): JsonResponse
    {
        Gate::authorize('update', $project);

        $project->update($request->validated());

        return response()->json([
            'message' => 'Proyecto actualizado correctamente.',
            'data' => $project->fresh('owner:id,name,email,role'),
        ]);
    }

    public function destroy(Project $project): JsonResponse
    {
        Gate::authorize('delete', $project);

        $project->delete();

        return response()->json([
            'message' => 'Proyecto eliminado correctamente.',
        ]);
    }
}
