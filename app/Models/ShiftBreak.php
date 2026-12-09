<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftBreak extends Model
{
    use HasFactory;

    protected $fillable = [
        'shift_id',
        'starts_at',
        'ends_at',
        'type',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function durationMinutes(): int
    {
        $seconds = $this->ends_at->getTimestamp() - $this->starts_at->getTimestamp();

        return max(0, (int) round($seconds / 60));
    }
}
