<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MachinePartRequirement extends Model
{
    use HasFactory;

    protected $fillable = [
        'machine_id', 'part_id', 'quantity', 'requirement_type',
        'frequency_id', 'performance_cycle_id',
    ];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2'];
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }

    public function frequency(): BelongsTo
    {
        return $this->belongsTo(Frequency::class);
    }

    public function performanceCycle(): BelongsTo
    {
        return $this->belongsTo(PerformanceCycle::class);
    }
}
