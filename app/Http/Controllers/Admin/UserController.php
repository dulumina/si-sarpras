<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * @return list<string>
     */
    private function assignableRoles(Request $request): array
    {
        return Role::query()
            ->where('name', '!=', 'super-admin')
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    /**
     * @param  list<string>  $roles
     */
    private function assertRolesAssignable(Request $request, array $roles): void
    {
        $allowed = $this->assignableRoles($request);
        abort_unless(collect($roles)->diff($allowed)->isEmpty(), 403, 'Role tidak diizinkan.');
    }

    private function ensureCanManageTarget(Request $request, User $user): void
    {
        if (! $request->user()->hasRole('super-admin') && $user->hasRole('super-admin')) {
            abort(403);
        }
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('admin/users/create', [
            'availableRoles' => $this->assignableRoles($request),
            'units' => Unit::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $roles = $request->input('roles', []);
        $unitRequired = collect($roles)->intersect(['kaprodi', 'pegawai'])->isNotEmpty();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'roles' => 'array',
            'unit_ids' => [$unitRequired ? 'required' : 'nullable', 'array', 'min:1'],
            'unit_ids.*' => ['integer', 'exists:units,id'],
        ]);

        $this->assertRolesAssignable($request, $roles);
        $unitIds = collect($request->input('unit_ids', []))->map('intval')->values()->all();

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'unit_id' => $unitIds[0] ?? null,
            'unit_ids' => $unitIds ?: null,
        ]);

        if ($request->has('roles')) {
            $user->assignRole($request->roles);
        }

        return redirect()->route('admin.users.index')->with('success', 'User berhasil dibuat.');
    }

    /**
     * Display a listing of the users.
     */
    public function index(Request $request): Response
    {
        $search = $request->get('search', '');
        $perPage = (int) $request->get('perPage', 10);

        $unitNames = Unit::pluck('name', 'id');
        $users = User::with(['roles', 'unit:id,name'])
            ->when(! $request->user()->hasRole('super-admin'), fn ($q) => $q->whereDoesntHave('roles', fn ($r) => $r->where('name', 'super-admin')))
            ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->paginate($perPage)
            ->through(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('name'),
                'units' => collect($user->unitIds())->map(fn ($id) => $unitNames[$id] ?? null)->filter()->values()->all(),
                'is_active' => $user->is_active,
                'created_at' => $user->created_at->format('Y-m-d H:i:s'),
            ]);

        return Inertia::render('admin/users/index', [
            'users' => $users->items(),
            'total' => $users->total(),
            'page' => $users->currentPage(),
            'perPage' => $users->perPage(),
            'search' => $search,
        ]);
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(Request $request, User $user): Response
    {
        $this->ensureCanManageTarget($request, $user);

        return Inertia::render('admin/users/edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('name'),
                'unit_ids' => $user->unitIds(),
            ],
            'availableRoles' => $this->assignableRoles($request),
            'units' => Unit::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureCanManageTarget($request, $user);

        $roles = $request->input('roles', []);
        $unitRequired = collect($roles)->intersect(['kaprodi', 'pegawai'])->isNotEmpty();

        $request->validate([
            'roles' => 'array',
            'unit_ids' => [$unitRequired ? 'required' : 'nullable', 'array', 'min:1'],
            'unit_ids.*' => ['integer', 'exists:units,id'],
        ]);

        $this->assertRolesAssignable($request, $roles);
        $unitIds = collect($request->input('unit_ids', []))->map('intval')->values()->all();

        $user->update([
            'unit_id' => $unitIds[0] ?? null,
            'unit_ids' => $unitIds ?: null,
        ]);
        $user->syncRoles($request->roles ?? []);

        return redirect()->route('admin.users.index')->with('success', 'User berhasil diperbarui.');
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->ensureCanManageTarget($request, $user);

        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User berhasil dihapus.');
    }
}
