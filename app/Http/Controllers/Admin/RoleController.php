<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /** @var list<string> */
    private const HIDDEN_ROLES = ['staf', 'dosen', 'auditor'];

    private function ensureSuperAdmin(Request $request): void
    {
        abort_unless($request->user()->hasRole('super-admin'), 403);
    }

    /**
     * Display a listing of the roles.
     */
    public function index(Request $request): Response
    {
        $this->ensureSuperAdmin($request);

        $search = $request->get('search', '');
        $perPage = (int) $request->get('perPage', 10);

        $roles = Role::with('permissions')
            ->when(! $request->user()->hasRole('super-admin'), fn ($q) => $q->where('name', '!=', 'super-admin'))
            ->whereNotIn('name', self::HIDDEN_ROLES)
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->paginate($perPage)
            ->through(fn ($role) => [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name'),
                'created_at' => $role->created_at->format('Y-m-d H:i:s'),
            ]);

        return Inertia::render('admin/roles/index', [
            'roles' => $roles->items(),
            'total' => $roles->total(),
            'page' => $roles->currentPage(),
            'perPage' => $roles->perPage(),
            'search' => $search,
        ]);
    }

    /**
     * Show the form for creating a new role.
     */
    public function create(Request $request): Response
    {
        $this->ensureSuperAdmin($request);

        return Inertia::render('admin/roles/create', [
            'availablePermissions' => Permission::all()->pluck('name'),
        ]);
    }

    /**
     * Store a newly created role in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        $request->validate([
            'name' => 'required|string|unique:roles,name',
            'permissions' => 'array',
        ]);

        $role = Role::create(['name' => $request->name]);
        $role->syncPermissions($request->permissions);

        return redirect()->route('admin.roles.index')->with('success', 'Role created successfully.');
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Request $request, Role $role): Response
    {
        $this->ensureSuperAdmin($request);

        return Inertia::render('admin/roles/edit', [
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name'),
            ],
            'availablePermissions' => Permission::all()->pluck('name'),
        ]);
    }

    /**
     * Update the specified role in storage.
     */
    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        $request->validate([
            'name' => 'required|string|unique:roles,name,'.$role->id,
            'permissions' => 'array',
        ]);

        $role->update(['name' => $request->name]);
        $role->syncPermissions($request->permissions);

        return redirect()->route('admin.roles.index')->with('success', 'Role updated successfully.');
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        if ($role->name === 'super-admin') {
            return redirect()->back()->with('error', 'Super Admin role cannot be deleted.');
        }

        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted successfully.');
    }
}
