<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyCapacity extends Model
{
    use HasFactory;

    protected $fillable = ['date', 'minutes'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }
}
