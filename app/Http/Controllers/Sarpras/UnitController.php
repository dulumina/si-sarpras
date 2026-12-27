<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UnitController extends Controller
{
    /**
     * Display a listing of the units.
     */
    public function index(Request $request): Response
    {
        $search = $request->get('search', '');
        $perPage = (int) $request->get('perPage', 10);

        $units = Unit::withCount('assets')
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($perPage)
            ->through(fn ($unit) => [
                'id' => $unit->id,
                'name' => $unit->name,
                'description' => $unit->description,
                'is_active' => $unit->is_active,
                'is_university_unit' => $unit->is_university_unit,
                'assets_count' => $unit->assets_count,
                'created_at' => $unit->created_at->format('Y-m-d H:i:s'),
            ]);

        return Inertia::render('sarpras/units/index', [
            'units' => $units->items(),
            'total' => $units->total(),
            'page' => $units->currentPage(),
            'perPage' => $units->perPage(),
            'search' => $search,
        ]);
    }

    /**
     * Show the form for creating a new unit.
     */
    public function create(): Response
    {
        return Inertia::render('sarpras/units/create');
    }

    /**
     * Store a newly created unit in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:units,name',
            'description' => 'nullable|string|max:1000',
            'is_university_unit' => 'boolean',
        ]);

        Unit::create($validated);

        return redirect()->route('units.index')->with('success', 'Unit berhasil dibuat.');
    }

    /**
     * Show the form for editing the specified unit.
     */
    public function edit(Unit $unit): Response
    {
        return Inertia::render('sarpras/units/edit', [
            'unit' => [
                'id' => $unit->id,
                'name' => $unit->name,
                'description' => $unit->description,
                'is_university_unit' => $unit->is_university_unit,
            ],
        ]);
    }

    /**
     * Update the specified unit in storage.
     */
    public function update(Request $request, Unit $unit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:units,name,'.$unit->id,
            'description' => 'nullable|string|max:1000',
            'is_university_unit' => 'boolean',
        ]);

        $unit->update($validated);

        return redirect()->route('units.index')->with('success', 'Unit berhasil diperbarui.');
    }

    /**
     * Delete the unit, or deactivate it when still referenced by assets.
     */
    public function destroy(Unit $unit): RedirectResponse
    {
        if ($unit->assets()->exists()) {
            $unit->update(['is_active' => false]);

            return redirect()->route('units.index')
                ->with('success', 'Unit masih dipakai aset, jadi dinonaktifkan alih-alih dihapus.');
        }

        $unit->delete();

        return redirect()->route('units.index')->with('success', 'Unit berhasil dihapus.');
    }
}
