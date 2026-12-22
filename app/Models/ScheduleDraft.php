<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleDraft extends Model
{
    use HasFactory;

    protected $fillable = [
        'machine_id', 'frequency_id', 'year', 'week',
        'assigned_date', 'planned_minutes', 'status',
    ];

    protected function casts(): array
    {
        return ['assigned_date' => 'date'];
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function frequency(): BelongsTo
    {
        return $this->belongsTo(Frequency::class);
    }
}
