<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\ApprovalFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class ApprovalFlowController extends Controller
{
    /** @var list<string> */
    private const HIDDEN_ROLES = ['super-admin', 'staf', 'dosen', 'auditor'];

    private function ensureSuperAdmin(Request $request): void
    {
        abort_unless($request->user()->hasRole('super-admin'), 403);
    }

    /**
     * @return list<string>
     */
    private function selectableRoles(): array
    {
        return Role::query()->whereNotIn('name', self::HIDDEN_ROLES)->orderBy('name')->pluck('name')->all();
    }

    /**
     * Show the editable loan approval flow.
     */
    public function edit(Request $request): Response
    {
        $this->ensureSuperAdmin($request);

        $flow = ApprovalFlow::firstOrCreate(
            ['module' => 'loan'],
            [
                'name' => 'Alur Persetujuan Peminjaman',
                'steps' => [],
                'is_active' => true,
            ],
        );

        return Inertia::render('sarpras/approval-flow/edit', [
            'flow' => [
                'name' => $flow->name,
                'steps' => $flow->steps,
            ],
            'roles' => $this->selectableRoles(),
        ]);
    }

    /**
     * Update the loan approval flow.
     */
    public function update(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        $roleNames = $this->selectableRoles();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.role' => ['required', 'string', Rule::in($roleNames)],
            'steps.*.title' => ['required', 'string', 'max:100'],
        ]);

        $flow = ApprovalFlow::firstOrCreate(
            ['module' => 'loan'],
            [
                'name' => 'Alur Persetujuan Peminjaman',
                'steps' => [],
                'is_active' => true,
            ],
        );

        $flow->update([
            'name' => $validated['name'],
            'steps' => array_values($validated['steps']),
        ]);

        return redirect()->route('approval_flow.edit')->with('success', 'Alur persetujuan berhasil disimpan.');
    }
}
