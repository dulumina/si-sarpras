<?php

use App\Enums\LoanStatus;
use App\Models\Asset;
use App\Models\LoanRequest;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Spatie\Permission\Models\Role;

test('pegawai requires a unit when creating and updating a user', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::firstOrCreate(['name' => 'admin']));
    Role::firstOrCreate(['name' => 'pegawai']);
    $unit = Unit::factory()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Petugas Unit',
        'email' => 'petugas@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'roles' => ['pegawai'],
    ])->assertSessionHasErrors('unit_ids');

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Petugas Unit',
        'email' => 'petugas@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'roles' => ['pegawai'],
        'unit_ids' => [$unit->id],
    ])->assertRedirect(route('admin.users.index'));

    $pegawai = User::where('email', 'petugas@example.com')->firstOrFail();
    expect($pegawai->unit_id)->toBe($unit->id)
        ->and($pegawai->unitIds())->toBe([$unit->id]);

    $this->actingAs($admin)->put(route('admin.users.update', $pegawai), [
        'roles' => ['pegawai'],
    ])->assertSessionHasErrors('unit_ids');

    Role::firstOrCreate(['name' => 'petugas-teknis']);

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Petugas Teknis',
        'email' => 'teknis@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'roles' => ['petugas-teknis'],
    ])->assertRedirect(route('admin.users.index'));

    expect(User::where('email', 'teknis@example.com')->firstOrFail()->unit_id)->toBeNull();
});

test('auditor role is visible and assignable without a unit', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::firstOrCreate(['name' => 'super-admin']));
    Role::firstOrCreate(['name' => 'auditor']);

    $this->actingAs($admin)->get(route('admin.roles.index'))
        ->assertOk()
        ->assertInertia(fn ($assert) => $assert->has('roles', 2));

    $this->actingAs($admin)->get(route('admin.users.create'))
        ->assertOk()
        ->assertInertia(fn ($assert) => $assert->where('availableRoles', ['auditor']));

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Super Admin Baru',
        'email' => 'superadmin-baru@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'roles' => ['super-admin'],
    ])->assertForbidden();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Auditor Baru',
        'email' => 'auditor-baru@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'roles' => ['auditor'],
    ])->assertRedirect(route('admin.users.index'));

    expect(User::where('email', 'auditor-baru@example.com')->firstOrFail()->hasRole('auditor'))->toBeTrue();
});

test('one pimpinan unit can manage multiple units', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $admin = roleUser('super-admin');
    [$firstUnit, $secondUnit, $otherUnit] = Unit::factory()->count(3)->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Pimpinan Multi Unit',
        'email' => 'pimpinan-multi@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'roles' => ['kaprodi'],
        'unit_ids' => [$firstUnit->id, $secondUnit->id],
    ])->assertRedirect(route('admin.users.index'));

    $leader = User::where('email', 'pimpinan-multi@example.com')->firstOrFail();
    expect($leader->unitIds())->toBe([$firstUnit->id, $secondUnit->id])
        ->and($leader->unit_id)->toBe($firstUnit->id);

    $this->actingAs($admin)->get(route('admin.users.edit', $leader))
        ->assertOk()
        ->assertInertia(fn ($assert) => $assert->where('user.unit_ids', [$firstUnit->id, $secondUnit->id]));

    $leader->givePermissionTo(['asset.view', 'loan.approve', 'disposal.view', 'disposal.create']);
    $firstAsset = Asset::factory()->create(['unit_id' => $firstUnit->id]);
    $secondAsset = Asset::factory()->create(['unit_id' => $secondUnit->id]);
    $otherAsset = Asset::factory()->create(['unit_id' => $otherUnit->id]);

    $this->actingAs($leader)->get(route('assets.index'))
        ->assertOk()
        ->assertInertia(fn ($assert) => $assert->has('assets', 2));

    $this->actingAs($leader)->get(route('assets.edit', $secondAsset))->assertOk();
    $this->actingAs($leader)->get(route('assets.edit', $otherAsset))->assertNotFound();

    $loan = LoanRequest::factory()->create([
        'status' => LoanStatus::Pending,
        'approval_steps' => [['role' => 'kaprodi', 'title' => 'Persetujuan Pimpinan Unit']],
    ]);
    $loan->items()->create(['asset_id' => $secondAsset->id]);

    $this->actingAs($leader)->post(route('loans.approve', $loan))
        ->assertRedirect(route('loans.show', $loan));
    expect($loan->fresh()->status)->toBe(LoanStatus::Approved);
});
