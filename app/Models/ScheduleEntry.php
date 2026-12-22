<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'machine_id', 'frequency_id', 'performance_task_id', 'date',
        'employee_id', 'planned_minutes', 'status', 'source',
        'schedule_draft_id', 'work_order_id',
    ];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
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

    public function draft(): BelongsTo
    {
        return $this->belongsTo(ScheduleDraft::class, 'schedule_draft_id');
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }
}
