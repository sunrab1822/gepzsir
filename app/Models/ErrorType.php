<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErrorType extends Model
{
    use HasFactory;

    protected $fillable = ['error_group_id', 'code', 'name', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function errorGroup(): BelongsTo
    {
        return $this->belongsTo(ErrorGroup::class);
    }
}
