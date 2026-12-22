<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErrorGroup extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name'];

    public function errorTypes(): HasMany
    {
        return $this->hasMany(ErrorType::class);
    }

    public function machines(): HasMany
    {
        return $this->hasMany(Machine::class);
    }
}
