<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerformanceTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'machine_id', 'performance_cycle_id', 'description', 'norm_minutes',
        'specialization_id', 'alternative_frequency_id', 'last_done_at',
        'last_done_counter', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['last_done_at' => 'date', 'last_done_counter' => 'decimal:1'];
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function performanceCycle(): BelongsTo
    {
        return $this->belongsTo(PerformanceCycle::class);
    }

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function alternativeFrequency(): BelongsTo
    {
        return $this->belongsTo(Frequency::class, 'alternative_frequency_id');
    }
}
