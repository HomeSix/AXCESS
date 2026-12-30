<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public const TYPES = ['annual', 'sick', 'emergency', 'unpaid', 'other'];

    public function index(Request $request): View
    {
        $actor = $request->user();

        $query = LeaveRequest::query()
            ->with(['user.position', 'reviewer'])
            ->when($actor->isAdmin(), fn ($query) => $query)
            ->when(! $actor->isAdmin(), function ($query) use ($actor) {
                $actor->isManager()
                    ? $query->whereHas('user', fn ($query) => $query->where('branch_id', $actor->branch_id))
                    : $query->where('user_id', $actor->id);
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->latest('starts_on')
            ->paginate(15)
            ->withQueryString();

        $pendingCount = LeaveRequest::query()
            ->pending()
            ->when(! $actor->isAdmin(), function ($query) use ($actor) {
                $actor->isManager()
                    ? $query->whereHas('user', fn ($query) => $query->where('branch_id', $actor->branch_id))
                    : $query->where('user_id', $actor->id);
            })
            ->count();

        return view('leave.index', [
            'actor' => $actor,
            'requests' => $query,
            'pendingCount' => $pendingCount,
            'types' => self::TYPES,
            'status' => $request->input('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();

        $data = $request->validate([
            'leave_type' => ['required', Rule::in(self::TYPES)],
            'starts_on' => ['required', 'date', 'after_or_equal:today'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $overlaps = LeaveRequest::query()
            ->where('user_id', $actor->id)
            ->whereIn('status', ['pending', 'approved'])
            ->where('starts_on', '<=', $data['ends_on'])
            ->where('ends_on', '>=', $data['starts_on'])
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages([
                'starts_on' => 'You already have a pending or approved leave in that period.',
            ]);
        }

        $leave = LeaveRequest::query()->create([
            'user_id' => $actor->id,
            'leave_type' => $data['leave_type'],
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        AuditLog::record('leave.requested', $leave, [], $this->auditedFields($leave));

        return redirect()
            ->route('leave.index')
            ->with('status', 'Leave request submitted.');
    }

    public function approve(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeReview($actor, $leaveRequest);
        $this->assertPending($leaveRequest);

        $notes = trim((string) $request->input('manager_notes'));

        $overlappingShifts = Shift::query()
            ->where('user_id', $leaveRequest->user_id)
            ->where('status', '!=', 'cancelled')
            ->where('starts_at', '<', $leaveRequest->ends_on->copy()->endOfDay())
            ->where('ends_at', '>', $leaveRequest->starts_on->copy()->startOfDay())
            ->get();

        // Clear the staff member's roster for the leave period. Their cancelled shifts stay
        // visible as "On leave" so a manager can assign a replacement to each slot.
        foreach ($overlappingShifts as $shift) {
            $shift->update(['status' => 'cancelled']);

            AuditLog::record('shift.cancelled', $shift, ['status' => 'scheduled'], ['status' => 'cancelled'], 'leave.approved');
        }

        $leaveRequest->update([
            'status' => 'approved',
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'manager_notes' => $notes !== '' ? $notes : null,
        ]);

        $selfReviewed = $actor->is($leaveRequest->user);
        $cancelledCount = $overlappingShifts->count();

        AuditLog::record('leave.approved', $leaveRequest, [], [
            'status' => 'approved',
            'reviewed_by' => $actor->id,
            'overlapping_shifts' => $cancelledCount,
        ], $selfReviewed ? 'self-approved' : null);

        $status = 'Leave approved.';

        if ($cancelledCount > 0) {
            $status .= ' '.$cancelledCount.' '.($cancelledCount === 1 ? 'shift was' : 'shifts were')
                .' removed from the schedule — assign a replacement on the Schedule page.';
        }

        return redirect()
            ->route('leave.index')
            ->with('status', $status);
    }

    public function reject(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeReview($actor, $leaveRequest);
        $this->assertPending($leaveRequest);

        $notes = trim((string) $request->input('manager_notes'));

        $leaveRequest->update([
            'status' => 'rejected',
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'manager_notes' => $notes !== '' ? $notes : null,
        ]);

        $selfReviewed = $actor->is($leaveRequest->user);

        AuditLog::record('leave.rejected', $leaveRequest, [], [
            'status' => 'rejected',
            'reviewed_by' => $actor->id,
        ], $selfReviewed ? 'self-rejected' : null);

        return redirect()
            ->route('leave.index')
            ->with('status', 'Leave rejected.');
    }

    public function cancel(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $actor = $request->user();

        $canCancel = $actor->isAdmin()
            || ($actor->is($leaveRequest->user))
            || ($actor->isManager() && (int) $leaveRequest->user->branch_id === (int) $actor->branch_id);

        abort_unless($canCancel, 403);
        $this->assertPending($leaveRequest, 'Only pending leave can be cancelled.');

        $leaveRequest->update(['status' => 'cancelled']);

        AuditLog::record('leave.cancelled', $leaveRequest, ['status' => 'pending'], ['status' => 'cancelled']);

        return redirect()
            ->route('leave.index')
            ->with('status', 'Leave request cancelled.');
    }

    /**
     * Admin: any request. Manager: only requests from their own branch and never their own.
     */
    private function authorizeReview(User $actor, LeaveRequest $leave): void
    {
        if ($actor->is($leave->user) && ! $actor->isAdmin()) {
            abort(403, 'You cannot review your own leave.');
        }

        if ($actor->isAdmin()) {
            return;
        }

        if ($actor->isManager() && (int) $leave->user->branch_id === (int) $actor->branch_id) {
            return;
        }

        abort(403);
    }

    private function assertPending(LeaveRequest $leave, string $message = 'This leave request has already been reviewed.'): void
    {
        if (! $leave->isPending()) {
            throw ValidationException::withMessages(['leave' => $message]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function auditedFields(LeaveRequest $leave): array
    {
        return [
            'user_id' => $leave->user_id,
            'leave_type' => $leave->leave_type,
            'starts_on' => $leave->starts_on->toDateString(),
            'ends_on' => $leave->ends_on->toDateString(),
            'status' => $leave->status,
        ];
    }
}
