<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Position extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'is_clinical',
        'leave_days',
    ];

    protected function casts(): array
    {
        return [
            'is_clinical' => 'boolean',
            'leave_days' => 'integer',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function staffingRequirements(): HasMany
    {
        return $this->hasMany(StaffingRequirement::class);
    }
}
