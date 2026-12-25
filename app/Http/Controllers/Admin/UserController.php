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
     * Show the form for creating a new user.
     */
    public function create(): Response
    {
        return Inertia::render('admin/users/create', [
            'availableRoles' => Role::all()->pluck('name'),
            'units' => Unit::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $roles = $request->input('roles', []);
        $unitRequired = collect($roles)->intersect(['petugas-teknis', 'kaprodi'])->isNotEmpty();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'roles' => 'array',
            'unit_id' => [$unitRequired ? 'required' : 'nullable', 'integer', 'exists:units,id'],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'unit_id' => $request->unit_id,
        ]);

        if ($request->has('roles')) {
            $user->assignRole($request->roles);
        }

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    /**
     * Display a listing of the users.
     */
    public function index(Request $request): Response
    {
        $search = $request->get('search', '');
        $perPage = (int) $request->get('perPage', 10);

        $users = User::with(['roles', 'unit:id,name'])
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"))
            ->paginate($perPage)
            ->through(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('name'),
                'unit' => $user->unit?->name,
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
    public function edit(User $user): Response
    {
        return Inertia::render('admin/users/edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('name'),
                'unit_id' => $user->unit_id,
            ],
            'availableRoles' => Role::all()->pluck('name'),
            'units' => Unit::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $roles = $request->input('roles', []);
        $unitRequired = collect($roles)->intersect(['petugas-teknis', 'kaprodi'])->isNotEmpty();

        $request->validate([
            'roles' => 'array',
            'unit_id' => [$unitRequired ? 'required' : 'nullable', 'integer', 'exists:units,id'],
        ]);

        $user->update(['unit_id' => $request->unit_id]);
        $user->syncRoles($request->roles);

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'You cannot delete yourself.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }

    /**
     * Activate a student / mahasiswa account after admin verification.
     */
    public function verify(User $user): RedirectResponse
    {
        if ($user->is_active || ! $user->student_id) {
            return redirect()->back()->with('error', 'Akun ini tidak menunggu verifikasi.');
        }

        $user->update(['is_active' => true]);
        $user->assignRole('mahasiswa');

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil diverifikasi dan diaktifkan.');
    }
}
