<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'type', 'machine_id', 'schedule_entry_id', 'frequency_id', 'performance_task_id',
        'started_at', 'finished_at', 'work_date', 'employee_id', 'partner_id',
        'repair_minutes', 'downtime_minutes', 'maintenance_kind',
        'error_type_id', 'action_type_id', 'hours_counter', 'pieces_counter',
        'title', 'description', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'work_date' => 'date',
            'hours_counter' => 'decimal:1',
            'pieces_counter' => 'decimal:1',
        ];
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function scheduleEntry(): BelongsTo
    {
        return $this->belongsTo(ScheduleEntry::class);
    }

    public function frequency(): BelongsTo
    {
        return $this->belongsTo(Frequency::class);
    }

    public function performanceTask(): BelongsTo
    {
        return $this->belongsTo(PerformanceTask::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function errorType(): BelongsTo
    {
        return $this->belongsTo(ErrorType::class);
    }

    public function actionType(): BelongsTo
    {
        return $this->belongsTo(ActionType::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parts(): HasMany
    {
        return $this->hasMany(WorkOrderPart::class);
    }
}
