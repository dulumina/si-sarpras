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
    private const HIDDEN_ROLES = ['super-admin', 'auditor'];

    /** @var array<string, string> */
    private const MODULES = [
        'loan' => 'Peminjaman',
        'procurement' => 'Pengadaan',
        'disposal' => 'Penghapusan',
    ];

    /** @var array<string, string> */
    private const SCOPES = [
        'regular' => 'Unit Biasa',
        'university' => 'Unit Universitas',
    ];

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
     * Show all editable approval flows (module x unit scope).
     */
    public function edit(Request $request): Response
    {
        $this->ensureSuperAdmin($request);

        $flows = [];
        foreach (self::MODULES as $module => $moduleLabel) {
            foreach (self::SCOPES as $scope => $scopeLabel) {
                $flow = ApprovalFlow::firstOrCreate(
                    ['module' => $module, 'unit_scope' => $scope],
                    [
                        'name' => "Alur Persetujuan {$moduleLabel} - {$scopeLabel}",
                        'steps' => [],
                        'is_active' => true,
                    ],
                );

                $flows[$module][$scope] = [
                    'name' => $flow->name,
                    'steps' => $flow->steps ?? [],
                ];
            }
        }

        return Inertia::render('sarpras/approval-flow/edit', [
            'flows' => $flows,
            'modules' => self::MODULES,
            'scopes' => self::SCOPES,
            'roles' => $this->selectableRoles(),
        ]);
    }

    /**
     * Update one approval flow (module x unit scope).
     */
    public function update(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        $roleNames = $this->selectableRoles();

        $validated = $request->validate([
            'module' => ['required', 'string', Rule::in(array_keys(self::MODULES))],
            'unit_scope' => ['required', 'string', Rule::in(array_keys(self::SCOPES))],
            'name' => ['required', 'string', 'max:100'],
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.role' => ['required', 'string', Rule::in($roleNames)],
            'steps.*.title' => ['required', 'string', 'max:100'],
        ]);

        $flow = ApprovalFlow::firstOrCreate(
            ['module' => $validated['module'], 'unit_scope' => $validated['unit_scope']],
            ['name' => $validated['name'], 'steps' => [], 'is_active' => true],
        );

        $flow->update([
            'name' => $validated['name'],
            'steps' => array_values($validated['steps']),
        ]);

        return redirect()->route('approval_flow.edit')->with('success', 'Alur persetujuan berhasil disimpan.');
    }
}
