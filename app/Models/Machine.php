<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Machine extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_number', 'type', 'name', 'manufacturer', 'manufacturer_details',
        'serial_number', 'production_year', 'purchased_at', 'commissioned_at',
        'warranty', 'plant', 'plant_unit', 'cost_center', 'error_group_id',
        'maintenance_planned', 'planning_offset', 'performance_alert_percent',
        'inspection_at', 'touch_protection_at', 'custom_date1', 'custom_date2',
        'image', 'notes', 'active',
    ];

    protected function casts(): array
    {
        return [
            'maintenance_planned' => 'boolean',
            'active' => 'boolean',
            'purchased_at' => 'date',
            'commissioned_at' => 'date',
            'inspection_at' => 'date',
            'touch_protection_at' => 'date',
            'custom_date1' => 'date',
            'custom_date2' => 'date',
        ];
    }

    public function errorGroup(): BelongsTo
    {
        return $this->belongsTo(ErrorGroup::class);
    }

    public function maintenanceTasks(): HasMany
    {
        return $this->hasMany(MaintenanceTask::class)->orderBy('sort_order');
    }

    public function performanceTasks(): HasMany
    {
        return $this->hasMany(PerformanceTask::class)->orderBy('sort_order');
    }

    public function partRequirements(): HasMany
    {
        return $this->hasMany(MachinePartRequirement::class);
    }

    public function counterReadings(): HasMany
    {
        return $this->hasMany(CounterReading::class)->orderByDesc('reading_date');
    }

    public function latestCounterReading(): HasOne
    {
        return $this->hasOne(CounterReading::class)->latestOfMany('reading_date');
    }

    public function scheduleEntries(): HasMany
    {
        return $this->hasMany(ScheduleEntry::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    /** Az adott gyakorisághoz tartozó teendők összesített normaideje percben. */
    public function normMinutesFor(Frequency $frequency): int
    {
        return (int) $this->maintenanceTasks()
            ->where('frequency_id', $frequency->id)
            ->sum('norm_minutes');
    }
}
