<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchedulingRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'default_shift_minutes',
        'break_minutes',
        'min_shift_minutes',
        'max_shift_minutes',
        'normal_min_doctor',
        'normal_min_nurse',
        'break_min_doctor',
        'break_min_nurse',
        'max_weekly_minutes',
        'min_rest_minutes',
    ];

    protected function casts(): array
    {
        return [
            'default_shift_minutes' => 'integer',
            'break_minutes' => 'integer',
            'min_shift_minutes' => 'integer',
            'max_shift_minutes' => 'integer',
            'normal_min_doctor' => 'integer',
            'normal_min_nurse' => 'integer',
            'break_min_doctor' => 'integer',
            'break_min_nurse' => 'integer',
            'max_weekly_minutes' => 'integer',
            'min_rest_minutes' => 'integer',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Resolve the rule for a branch: branch override → global row → safe defaults.
     */
    public static function forBranch(?int $branchId = null): self
    {
        if ($branchId !== null) {
            $rule = static::query()->where('branch_id', $branchId)->first();

            if ($rule !== null) {
                return $rule;
            }
        }

        $global = static::query()->whereNull('branch_id')->first();

        if ($global !== null) {
            return $global;
        }

        return new static([
            'branch_id' => null,
            'default_shift_minutes' => 600,
            'break_minutes' => 60,
            'min_shift_minutes' => 240,
            'max_shift_minutes' => 720,
            'normal_min_doctor' => 1,
            'normal_min_nurse' => 2,
            'break_min_doctor' => 1,
            'break_min_nurse' => 1,
            'max_weekly_minutes' => 2700,
            'min_rest_minutes' => 480,
        ]);
    }
}
