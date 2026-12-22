<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CounterReading extends Model
{
    use HasFactory;

    protected $fillable = ['machine_id', 'reading_date', 'hours', 'pieces', 'user_id', 'source'];

    protected function casts(): array
    {
        return [
            'reading_date' => 'date',
            'hours' => 'decimal:1',
            'pieces' => 'decimal:1',
        ];
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
