<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Position;
use App\Models\SchedulingRule;
use App\Models\ShiftTemplate;
use App\Models\StaffingRequirement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsController extends Controller
{
    private const RULE_FIELDS = [
        'default_shift_minutes',
        'break_minutes',
        'min_shift_minutes',
        'max_shift_minutes',
        'max_weekly_minutes',
        'min_rest_minutes',
    ];

    public function index(): View
    {
        return view('settings.index', [
            'rule' => SchedulingRule::forBranch(null),
            'branches' => Branch::query()
                ->with(['departments', 'staffingRequirements.position'])
                ->orderBy('name')
                ->get(),
            'positions' => Position::query()->orderBy('name')->get(),
            'templates' => ShiftTemplate::query()->with('branch')->orderBy('branch_id')->orderBy('start_time')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'default_shift_minutes' => ['required', 'integer', 'between:60,1440'],
            'break_minutes' => ['required', 'integer', 'between:0,240'],
            'min_shift_minutes' => ['required', 'integer', 'between:60,1440'],
            'max_shift_minutes' => ['required', 'integer', 'between:60,1440', 'gte:min_shift_minutes'],
            'max_weekly_minutes' => ['required', 'integer', 'between:0,10080'],
            'min_rest_minutes' => ['required', 'integer', 'between:0,1440'],
        ]);

        $rule = SchedulingRule::forBranch(null);
        $old = $rule->only(self::RULE_FIELDS);

        $rule->fill($data)->save();
        $rule->refresh();

        AuditLog::record('settings.updated', $rule, $old, $rule->only(self::RULE_FIELDS));

        return redirect()
            ->route('settings.index')
            ->with('status', 'Scheduling rules saved.');
    }

    public function updateRequirements(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'requirements' => ['required', 'array'],
            'requirements.*.normal_min' => ['required', 'integer', 'between:0,20'],
            'requirements.*.break_min' => ['required', 'integer', 'between:0,20'],
        ]);

        DB::transaction(function () use ($data): void {
            foreach ($data['requirements'] as $id => $values) {
                $requirement = StaffingRequirement::query()->with('position')->find($id);

                if ($requirement === null) {
                    continue;
                }

                $normal = (int) $values['normal_min'];
                $break = (int) $values['break_min'];

                if ($break > $normal) {
                    throw ValidationException::withMessages([
                        "requirements.{$id}.break_min" => 'Break minimum cannot exceed the normal minimum for '
                            .($requirement->position?->name ?? 'this position').'.',
                    ]);
                }

                $old = ['normal_min' => $requirement->normal_min, 'break_min' => $requirement->break_min];

                $requirement->update([
                    'normal_min' => $normal,
                    'break_min' => $break,
                ]);

                AuditLog::record('settings.requirement.updated', $requirement, $old, [
                    'normal_min' => $normal,
                    'break_min' => $break,
                ]);
            }
        });

        return redirect()
            ->route('settings.index')
            ->with('status', 'Coverage requirements saved.');
    }

    public function updatePositions(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'positions' => ['required', 'array'],
            'positions.*.leave_days' => ['required', 'integer', 'between:0,365'],
        ]);

        DB::transaction(function () use ($data): void {
            foreach ($data['positions'] as $id => $values) {
                $position = Position::query()->find($id);

                if ($position === null) {
                    continue;
                }

                $old = ['leave_days' => $position->leave_days];
                $position->update(['leave_days' => (int) $values['leave_days']]);

                AuditLog::record('settings.position.updated', $position, $old, [
                    'leave_days' => (int) $values['leave_days'],
                ]);
            }
        });

        return redirect()
            ->route('settings.index')
            ->with('status', 'Position allowances saved.');
    }
}
