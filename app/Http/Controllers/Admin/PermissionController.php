<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PermissionScanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    private function ensureSuperAdmin(Request $request): void
    {
        abort_unless($request->user()->hasRole('super-admin'), 403);
    }

    /**
     * Display a listing of the permissions.
     */
    public function index(Request $request): Response
    {
        $this->ensureSuperAdmin($request);

        return Inertia::render('admin/permissions/index', [
            'permissions' => Permission::all()->map(fn ($permission) => [
                'id' => $permission->id,
                'name' => $permission->name,
                'created_at' => $permission->created_at->format('Y-m-d H:i:s'),
            ]),
        ]);
    }

    /**
     * Scan permissions in the codebase and database.
     */
    public function scan(Request $request, PermissionScanner $scanner): Response
    {
        $this->ensureSuperAdmin($request);

        return Inertia::render('admin/permissions/scan', [
            'scanResults' => $scanner->getPermissionsData(),
        ]);
    }

    /**
     * Store a newly created permission in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        $request->validate([
            'name' => 'required|string|unique:permissions,name',
        ]);

        Permission::create(['name' => $request->name]);

        return redirect()->back()->with('success', 'Permission created successfully.');
    }

    /**
     * Store multiple permissions at once.
     */
    public function storeBulk(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        $request->validate([
            'names' => 'required|array',
            'names.*' => 'required|string',
        ]);

        foreach ($request->names as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        return redirect()->back()->with('success', count($request->names).' permissions created successfully.');
    }

    /**
     * Remove the specified permission from storage.
     */
    public function destroy(Request $request, Permission $permission): RedirectResponse
    {
        $this->ensureSuperAdmin($request);

        $permission->delete();

        return redirect()->route('admin.permissions.index')->with('success', 'Permission deleted successfully.');
    }
}
