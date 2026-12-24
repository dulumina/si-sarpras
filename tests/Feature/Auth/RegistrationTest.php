<?php

use App\Models\ApprovalFlow;
use App\Models\Asset;
use App\Models\LoanRequest;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('student registration requires admin verification before login and loan request', function () {
    $student = Student::factory()->create([
        'student_number' => 'STD-00042',
        'email' => 'budi@example.com',
    ]);

    $response = $this->post(route('register.store'), [
        'student_number' => 'std-00042',
        'email' => 'BUDI@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertGuest();
    $response->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $user = User::where('email', 'budi@example.com')->firstOrFail();
    expect($user->student_id)->toBe($student->id)
        ->and($user->name)->toBe($student->name)
        ->and($user->is_active)->toBeFalse()
        ->and($user->hasRole('mahasiswa'))->toBeFalse()
        ->and($user->can('loan.create'))->toBeFalse();

    $this->post(route('login.store'), [
        'email' => 'std-00042',
        'password' => 'password',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->post(route('admin.users.verify', $user))
        ->assertRedirect(route('admin.users.index'));

    $user->refresh();
    expect($user->is_active)->toBeTrue()
        ->and($user->hasRole('mahasiswa'))->toBeTrue()
        ->and($user->can('loan.create'))->toBeTrue();

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'email' => 'std-00042',
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);

    ApprovalFlow::firstOrCreate(['module' => 'loan'], [
        'name' => 'Alur Persetujuan Peminjaman',
        'steps' => [['role' => 'admin', 'title' => 'Verifikasi Admin']],
        'is_active' => true,
    ]);
    $asset = Asset::factory()->create();

    $this->post(route('loans.store'), [
        'purpose' => 'Kegiatan praktikum',
        'borrowed_at' => '2026-12-01 08:00',
        'due_at' => '2026-12-03 08:00',
        'asset_ids' => [$asset->id],
        'room_ids' => [],
    ])->assertRedirect(route('loans.show', LoanRequest::first()));

    expect(LoanRequest::first()->user_id)->toBe($user->id);
});

test('non-admin cannot verify a pending student account', function () {
    $student = Student::factory()->create();
    $user = User::factory()->create(['student_id' => $student->id, 'is_active' => false]);

    $this->actingAs(User::factory()->create())
        ->post(route('admin.users.verify', $user))
        ->assertForbidden();

    expect($user->fresh()->is_active)->toBeFalse();
});

test('admin cannot verify an account without student data', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $user = User::factory()->create(['is_active' => false]);

    $this->actingAs($admin)
        ->post(route('admin.users.verify', $user))
        ->assertSessionHas('error');

    expect($user->fresh()->is_active)->toBeFalse();
});

test('registration rejects unknown NIS/NIM', function () {
    $response = $this->post(route('register.store'), [
        'student_number' => 'STD-99999',
        'email' => 'unknown@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors('student_number');
    $this->assertGuest();
});

test('registration rejects duplicate NIS/NIM', function () {
    $student = Student::factory()->create(['student_number' => 'STD-00042']);
    User::factory()->create(['student_id' => $student->id]);

    $response = $this->post(route('register.store'), [
        'student_number' => 'STD-00042',
        'email' => 'other@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors('student_number');
    $this->assertGuest();
});

test('registration requires matching email when student has one', function () {
    Student::factory()->create([
        'student_number' => 'STD-00042',
        'email' => 'budi@example.com',
    ]);

    $response = $this->post(route('register.store'), [
        'student_number' => 'STD-00042',
        'email' => 'lain@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});
