<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;



class Task extends Model
{
    use HasFactory, SoftDeletes;
    protected $appends = ['allowed_next_statuses'];

    public const STATUS_PENDIENTE = 'pendiente';
    public const STATUS_EN_PROGRESO = 'en_progreso';
    public const STATUS_EN_REVISION = 'en_revision';
    public const STATUS_COMPLETADA = 'completada';

    /**
     * Mapa de transiciones permitidas entre estados.
     */
    public const VALID_TRANSITIONS = [
        self::STATUS_PENDIENTE => [self::STATUS_EN_PROGRESO],
        self::STATUS_EN_PROGRESO => [self::STATUS_PENDIENTE, self::STATUS_EN_REVISION],
        self::STATUS_EN_REVISION => [self::STATUS_EN_PROGRESO, self::STATUS_COMPLETADA],
        self::STATUS_COMPLETADA => [self::STATUS_EN_REVISION],
    ];

    protected $fillable = [
        'title',
        'description',
        'status',
        'priority',
        'project_id',
        'assigned_to',
        'due_date',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date:Y-m-d',
            'completed_at' => 'datetime',
        ];
    }

    public function canTransitionTo(string $newStatus): bool
    {
        if ($this->status === $newStatus) {
            return false;
        }

        $allowed = self::VALID_TRANSITIONS[$this->status] ?? [];

        return in_array($newStatus, $allowed, true);
    }

    public function allowedNextStatuses(): array
    {
        return self::VALID_TRANSITIONS[$this->status] ?? [];
    }

    public function getAllowedNextStatusesAttribute(): array
    {
        return $this->allowedNextStatuses();
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
