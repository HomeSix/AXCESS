<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Replacement extends Model
{
    use HasFactory;

    protected $fillable = [
        'original_shift_id',
        'absent_user_id',
        'replacement_user_id',
        'standby_duty_id',
        'reason',
        'created_by',
    ];

    public function originalShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'original_shift_id');
    }

    public function absentUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'absent_user_id');
    }

    public function replacementUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replacement_user_id');
    }

    public function standbyDuty(): BelongsTo
    {
        return $this->belongsTo(StandbyDuty::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
