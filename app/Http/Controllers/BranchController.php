<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Services\BranchProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function create(): View
    {
        $branch = new Branch([
            'timezone' => 'Asia/Kuala_Lumpur',
            'opens_at' => '08:00',
            'closes_at' => '22:00',
            'is_24_hours' => false,
            'is_active' => true,
        ]);

        return view('branches.create', ['branch' => $branch]);
    }

    public function store(Request $request, BranchProvisioner $provisioner): RedirectResponse
    {
        $data = $this->validated($request);

        $branch = DB::transaction(function () use ($data, $provisioner): Branch {
            $branch = Branch::query()->create($data);

            $provisioner->provision($branch);

            AuditLog::record('branch.created', $branch, [], $branch->only($this->auditedFields()));

            return $branch;
        });

        return redirect()
            ->route('dashboard')
            ->with('status', "Branch {$branch->code} created and provisioned.");
    }

    public function edit(Branch $branch): View
    {
        return view('branches.edit', ['branch' => $branch]);
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $data = $this->validated($request, $branch);

        DB::transaction(function () use ($branch, $data): void {
            $old = $branch->only($this->auditedFields());

            $branch->update($data);

            AuditLog::record('branch.updated', $branch, $old, $branch->only($this->auditedFields()));
        });

        return redirect()
            ->route('dashboard')
            ->with('status', "Branch {$branch->code} updated.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Branch $branch = null): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('branches', 'code')->ignore($branch?->id),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'opens_at' => ['required', 'date_format:H:i'],
            'closes_at' => ['required', 'date_format:H:i'],
            'is_24_hours' => ['nullable', 'boolean'],
        ]);

        $data['is_24_hours'] = $request->boolean('is_24_hours');

        return $data;
    }

    /**
     * @return list<string>
     */
    private function auditedFields(): array
    {
        return ['name', 'code', 'address', 'opens_at', 'closes_at', 'is_24_hours'];
    }
}
