<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property int         $id
 * @property int         $tenant_id
 * @property int         $project_id
 * @property int         $creator_id
 * @property int|null    $assignee_id
 * @property int|null    $parent_id
 * @property string      $title
 * @property string|null $description
 * @property string      $status
 * @property string      $priority
 * @property int         $position
 * @property string|null $due_date
 * @property string|null $completed_at
 * @property int|null    $estimated_hours
 * @property int|null    $actual_hours
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class Task extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'tenant_id', 'project_id', 'creator_id', 'assignee_id', 'parent_id',
        'title', 'description', 'status', 'priority', 'position',
        'due_date', 'completed_at', 'estimated_hours', 'actual_hours',
    ];

    protected $casts = [
        'due_date'     => 'date',
        'completed_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'parent_id');
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(Task::class, 'parent_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class, 'task_label');
    }

    /** @param Builder<Task> $query */
    public function scopeForTenant(Builder $query, int $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }

    /**
     * @param Builder<Task> $query
     * @param array<string, mixed> $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['priority'] ?? null, fn($q, $v) => $q->where('priority', $v))
            ->when($filters['assignee_id'] ?? null, fn($q, $v) => $q->where('assignee_id', $v))
            ->when($filters['due_date_from'] ?? null, fn($q, $v) => $q->whereDate('due_date', '>=', $v))
            ->when($filters['due_date_to'] ?? null, fn($q, $v) => $q->whereDate('due_date', '<=', $v))
            ->when($filters['search'] ?? null, fn($q, $v) => $q->where('title', 'like', "%{$v}%"));
    }
}
