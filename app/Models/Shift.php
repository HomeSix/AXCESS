<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'branch_id',
        'department_id',
        'shift_template_id',
        'starts_at',
        'ends_at',
        'status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ShiftTemplate::class, 'shift_template_id');
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(ShiftBreak::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function replacements(): HasMany
    {
        return $this->hasMany(Replacement::class, 'original_shift_id');
    }

    /**
     * Shifts that overlap the given [from, to) window.
     */
    public function scopeBetween(Builder $query, $from, $to): Builder
    {
        return $query->where('starts_at', '<', $to)->where('ends_at', '>', $from);
    }

    public function durationMinutes(): int
    {
        $seconds = $this->ends_at->getTimestamp() - $this->starts_at->getTimestamp();

        return max(0, (int) round($seconds / 60));
    }

    public function breakMinutes(): int
    {
        return (int) $this->breaks->sum(fn (ShiftBreak $break) => $break->durationMinutes());
    }

    public function workedMinutes(): int
    {
        return max(0, $this->durationMinutes() - $this->breakMinutes());
    }

    public function isOvernight(): bool
    {
        return $this->starts_at->toDateString() !== $this->ends_at->toDateString();
    }
}
