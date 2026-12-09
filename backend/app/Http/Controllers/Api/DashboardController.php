<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $user = auth('api')->user();

        $baseQuery = Task::query();
        if (! $user->isAdmin()) {
            $baseQuery->where('assigned_to', $user->id);
        }

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $priorityCounts = (clone $baseQuery)
            ->selectRaw('priority, COUNT(*) as total')
            ->groupBy('priority')
            ->pluck('total', 'priority');

        $upcomingTasks = (clone $baseQuery)
            ->with(['project:id,name', 'assignee:id,name'])
            ->where('status', '!=', Task::STATUS_COMPLETADA)
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [now()->toDateString(), now()->addDays(7)->toDateString()])
            ->orderBy('due_date')
            ->limit(8)
            ->get();

        return response()->json([
            'summary' => [
                'total_projects' => Project::where('status', 'activo')->count(),
                'total_tasks' => (clone $baseQuery)->count(),
                'by_status' => [
                    'pendiente' => (int) ($statusCounts['pendiente'] ?? 0),
                    'en_progreso' => (int) ($statusCounts['en_progreso'] ?? 0),
                    'en_revision' => (int) ($statusCounts['en_revision'] ?? 0),
                    'completada' => (int) ($statusCounts['completada'] ?? 0),
                ],
                'by_priority' => [
                    'baja' => (int) ($priorityCounts['baja'] ?? 0),
                    'media' => (int) ($priorityCounts['media'] ?? 0),
                    'alta' => (int) ($priorityCounts['alta'] ?? 0),
                    'crítica' => (int) ($priorityCounts['crítica'] ?? 0),
                ],
            ],
            'upcoming_tasks' => $upcomingTasks,
        ]);
    }
}
