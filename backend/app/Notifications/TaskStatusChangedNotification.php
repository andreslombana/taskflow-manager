<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Task $task,
        public User $changedBy,
        public string $fromStatus,
        public string $toStatus,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Tarea actualizada: {$this->task->title}")
            ->greeting("Hola {$notifiable->name},")
            ->line("El usuario {$this->changedBy->name} cambió el estado de la tarea \"{$this->task->title}\".")
            ->line("Estado anterior: {$this->fromStatus}")
            ->line("Nuevo estado: {$this->toStatus}")
            ->line('Proyecto: ' . ($this->task->project?->name ?? 'Sin proyecto'))
            ->salutation('Equipo TaskFlow Task Manager');
    }
}
