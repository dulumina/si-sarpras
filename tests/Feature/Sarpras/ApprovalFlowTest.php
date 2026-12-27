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

test('approval flow edit page renders all module scopes', function () {
    $user = superAdminUser();
    ApprovalFlow::create([
        'module' => 'loan',
        'unit_scope' => 'regular',
        'name' => 'Alur Persetujuan Peminjaman',
        'steps' => [['role' => 'admin', 'title' => 'Verifikasi Admin Sarpras']],
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)->get(route('approval_flow.edit'));

    $response->assertOk()->assertInertia(fn ($assert) => $assert
        ->component('sarpras/approval-flow/edit')
        ->has('flows.loan.regular.steps', 1)
        ->has('modules')
        ->has('scopes')
        ->has('roles')
    );
});

test('approval flow edit page creates missing flow combinations', function () {
    $user = superAdminUser();
    Role::firstOrCreate(['name' => 'admin']);

    $this->actingAs($user)->get(route('approval_flow.edit'))->assertOk();

    expect(ApprovalFlow::query()->count())->toBe(6);
});

test('approval flow can be updated per module and scope', function () {
    $user = superAdminUser();
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'pimpinan']);

    $response = $this->actingAs($user)->put(route('approval_flow.update'), [
        'module' => 'loan',
        'unit_scope' => 'university',
        'name' => 'Alur Peminjaman Unit Universitas',
        'steps' => [
            ['role' => 'admin', 'title' => 'Verifikasi Admin IT'],
            ['role' => 'pimpinan', 'title' => 'Persetujuan Pimpinan'],
        ],
    ]);

    $response->assertRedirect(route('approval_flow.edit'));
    $flow = ApprovalFlow::where('module', 'loan')->where('unit_scope', 'university')->first();
    expect($flow->steps)->toHaveCount(2)
        ->and($flow->steps[0]['role'])->toBe('admin');
});

test('approval flow rejects unknown roles', function () {
    $user = superAdminUser();

    $response = $this->actingAs($user)->put(route('approval_flow.update'), [
        'module' => 'loan',
        'unit_scope' => 'regular',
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
        'module' => 'loan',
        'unit_scope' => 'regular',
        'name' => 'Alur',
        'steps' => [],
    ]);

    $response->assertSessionHasErrors('steps');
});
