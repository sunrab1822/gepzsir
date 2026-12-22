<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partner extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'tax_number', 'zip', 'city', 'address', 'contact_person',
        'phone', 'email', 'website', 'is_supplier', 'is_external_maintainer', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_supplier' => 'boolean',
            'is_external_maintainer' => 'boolean',
        ];
    }

    public function parts(): HasMany
    {
        return $this->hasMany(Part::class);
    }
}
