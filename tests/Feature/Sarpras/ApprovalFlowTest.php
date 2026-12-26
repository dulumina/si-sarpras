<?php

use App\Models\ApprovalFlow;
use App\Models\User;
use Spatie\Permission\Models\Role;

function superAdminUser(): User
{
    $user = User::factory()->create();
    $role = Role::firstOrCreate(['name' => 'super-admin']);
    $user->assignRole($role);

    return $user;
}

test('guests are redirected to login when visiting approval flow', function () {
    $this->get(route('approval_flow.edit'))->assertRedirect(route('login'));
});

test('non super-admin cannot edit approval flow', function () {
    $user = User::factory()->create();
    $admin = Role::firstOrCreate(['name' => 'admin']);
    $user->assignRole($admin);

    $this->actingAs($user)->get(route('approval_flow.edit'))->assertForbidden();
});

test('approval flow edit page renders current steps', function () {
    $user = superAdminUser();
    ApprovalFlow::create([
        'module' => 'loan',
        'name' => 'Alur Persetujuan Peminjaman',
        'steps' => [['role' => 'admin', 'title' => 'Verifikasi Admin Sarpras']],
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)->get(route('approval_flow.edit'));

    $response->assertOk()->assertInertia(fn ($assert) => $assert
        ->component('sarpras/approval-flow/edit')
        ->where('flow.name', 'Alur Persetujuan Peminjaman')
        ->has('flow.steps', 1)
        ->has('roles')
    );
});

test('approval flow edit page creates empty flow when missing', function () {
    $user = superAdminUser();
    Role::firstOrCreate(['name' => 'admin']);

    $response = $this->actingAs($user)->get(route('approval_flow.edit'));

    $response->assertOk();
    expect(ApprovalFlow::where('module', 'loan')->exists())->toBeTrue();
});

test('approval flow can be updated', function () {
    $user = superAdminUser();
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'pimpinan']);

    $response = $this->actingAs($user)->put(route('approval_flow.update'), [
        'name' => 'Alur Persetujuan Peminjaman',
        'steps' => [
            ['role' => 'admin', 'title' => 'Verifikasi Admin Sarpras'],
            ['role' => 'pimpinan', 'title' => 'Persetujuan Pimpinan'],
        ],
    ]);

    $response->assertRedirect(route('approval_flow.edit'));
    $flow = ApprovalFlow::where('module', 'loan')->first();
    expect($flow->steps)->toHaveCount(2);
    expect($flow->steps[0]['role'])->toBe('admin');
});

test('approval flow rejects unknown roles', function () {
    $user = superAdminUser();

    $response = $this->actingAs($user)->put(route('approval_flow.update'), [
        'name' => 'Alur',
        'steps' => [
            ['role' => 'tidak-ada', 'title' => 'Langkah'],
        ],
    ]);

    $response->assertSessionHasErrors('steps.0.role');
});

test('approval flow requires at least one step', function () {
    $user = superAdminUser();

    $response = $this->actingAs($user)->put(route('approval_flow.update'), [
        'name' => 'Alur',
        'steps' => [],
    ]);

    $response->assertSessionHasErrors('steps');
});
