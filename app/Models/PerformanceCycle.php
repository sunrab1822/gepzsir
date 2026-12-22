<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerformanceCycle extends Model
{
    use HasFactory;

    protected $fillable = ['value', 'unit', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function getLabelAttribute(): string
    {
        return number_format($this->value, 0, ',', ' ') . ' ' . $this->unit;
    }
}
