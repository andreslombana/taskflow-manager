<?php

namespace App\Listeners;

use App\Events\TaskStatusChanged;
use App\Models\ActivityLog;
use App\Notifications\TaskStatusChangedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class LogAndNotifyTaskStatusChange implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(TaskStatusChanged $event): void
    {
        $task = $event->task->loadMissing(['assignee', 'project.owner']);

        // 1. Registrar el cambio en la tabla activity_logs
        ActivityLog::create([
            'task_id' => $task->id,
            'user_id' => $event->changedBy->id,
            'from_status' => $event->fromStatus,
            'to_status' => $event->toStatus,
            'description' => "{$event->changedBy->name} cambió el estado de '{$event->fromStatus}' a '{$event->toStatus}'.",
        ]);

        // 2. Notificar al usuario asignado (o al dueño del proyecto si no hay asignado)
        $recipient = $task->assignee ?? $task->project?->owner;

        if ($recipient) {
            $recipient->notify(new TaskStatusChangedNotification(
                $task,
                $event->changedBy,
                $event->fromStatus,
                $event->toStatus
            ));
        }

        Log::info("Cola procesada: Tarea #{$task->id} ({$event->fromStatus} -> {$event->toStatus}) por {$event->changedBy->email}");
    }
}
