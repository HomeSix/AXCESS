<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'role',
        'branch_id',
        'department_id',
        'position_id',
        'phone',
        'employee_no',
        'employment_type',
        'status',
        'leave_entitlement_days',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'leave_entitlement_days' => 'integer',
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

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function createdShifts(): HasMany
    {
        return $this->hasMany(Shift::class, 'created_by');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function reviewedLeaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'reviewed_by');
    }

    public function standbyDuties(): HasMany
    {
        return $this->hasMany(StandbyDuty::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    public function canManage(): bool
    {
        return in_array($this->role, ['admin', 'manager'], true);
    }

    public function managesBranch(?int $branchId): bool
    {
        if ($branchId === null) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        return $this->isManager() && (int) $this->branch_id === (int) $branchId;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];

        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : '?';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Annual leave allowance: personal override → position default → 14 days.
     */
    public function leaveAllowance(): int
    {
        if ($this->leave_entitlement_days !== null) {
            return (int) $this->leave_entitlement_days;
        }

        return (int) ($this->position?->leave_days ?? 14);
    }

    /**
     * Approved leave days used in the given calendar year.
     */
    public function leaveDaysUsed(?int $year = null): int
    {
        $year ??= (int) now()->year;

        return (int) $this->leaveRequests()
            ->where('status', 'approved')
            ->whereYear('starts_on', $year)
            ->get()
            ->sum(fn (LeaveRequest $leave) => $leave->days());
    }
}
