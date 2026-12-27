<?php

use App\Models\Unit;
use App\Models\User;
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
    ])->assertSessionHasErrors('unit_id');

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Petugas Unit',
        'email' => 'petugas@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'roles' => ['pegawai'],
        'unit_id' => $unit->id,
    ])->assertRedirect(route('admin.users.index'));

    $pegawai = User::where('email', 'petugas@example.com')->firstOrFail();
    expect($pegawai->unit_id)->toBe($unit->id);

    $this->actingAs($admin)->put(route('admin.users.update', $pegawai), [
        'roles' => ['pegawai'],
    ])->assertSessionHasErrors('unit_id');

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
