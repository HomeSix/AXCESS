<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'address',
        'phone',
        'timezone',
        'opens_at',
        'closes_at',
        'is_24_hours',
        'is_active',
        'schedule_view',
    ];

    protected function casts(): array
    {
        return [
            'opens_at' => 'string',
            'closes_at' => 'string',
            'is_24_hours' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function shiftTemplates(): HasMany
    {
        return $this->hasMany(ShiftTemplate::class);
    }

    public function staffingRequirements(): HasMany
    {
        return $this->hasMany(StaffingRequirement::class);
    }

    public function schedulingRules(): HasMany
    {
        return $this->hasMany(SchedulingRule::class);
    }

    public function standbyDuties(): HasMany
    {
        return $this->hasMany(StandbyDuty::class);
    }
}
