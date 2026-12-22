<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'title', 'group_name', 'position', 'specialization_id',
        'is_lead', 'hired_at', 'work_phone', 'work_email',
        'address', 'phone', 'email', 'notes', 'active',
    ];

    protected function casts(): array
    {
        return [
            'is_lead' => 'boolean',
            'active' => 'boolean',
            'hired_at' => 'date',
        ];
    }

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }
}
