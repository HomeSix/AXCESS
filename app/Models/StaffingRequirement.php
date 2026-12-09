<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffingRequirement extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'department_id',
        'position_id',
        'normal_min',
        'break_min',
    ];

    protected function casts(): array
    {
        return [
            'normal_min' => 'integer',
            'break_min' => 'integer',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }
}
