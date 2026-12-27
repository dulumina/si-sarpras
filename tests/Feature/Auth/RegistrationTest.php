<?php

use App\Models\Student;
use App\Models\User;
use App\Notifications\Sarpras\StudentSelfRegistered;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('student registration creates student and pending account then notifies admins', function () {
    Notification::fake();

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('super-admin');

    $response = $this->post(route('register.store'), [
        'student_number' => 'STD-00042',
        'name' => 'Budi Santoso',
        'class_name' => 'XII-A',
        'email' => 'budi@example.com',
        'phone' => '08123456789',
    ]);

    $this->assertGuest();
    $response->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $student = Student::query()->where('student_number', 'STD-00042')->firstOrFail();
    expect($student->name)->toBe('Budi Santoso')
        ->and($student->email)->toBe('budi@example.com');

    $user = User::query()->where('email', 'budi@example.com')->firstOrFail();
    expect($user->student_id)->toBe($student->id)
        ->and($user->name)->toBe('Budi Santoso')
        ->and($user->is_active)->toBeFalse()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->hasRole('mahasiswa'))->toBeTrue();

    $this->assertTrue(Hash::check(User::DEFAULT_STUDENT_PASSWORD, $user->password));

    $this->post(route('login.store'), [
        'email' => 'budi@example.com',
        'password' => User::DEFAULT_STUDENT_PASSWORD,
    ])->assertSessionHasErrors('email');
    $this->assertGuest();

    Notification::assertSentTo($admin, StudentSelfRegistered::class, function (StudentSelfRegistered $notification) use ($student): bool {
        return $notification->url === route('students.index', ['search' => $student->student_number]);
    });
    Notification::assertSentTo($superAdmin, StudentSelfRegistered::class);
});

test('registered student can login after activation then must change password', function () {
    $this->post(route('register.store'), [
        'student_number' => 'STD-00099',
        'name' => 'Siswa Baru',
        'email' => 'siswa@example.com',
        'phone' => '081200000099',
    ])->assertRedirect(route('login'));

    $student = Student::query()->where('student_number', 'STD-00099')->firstOrFail();
    $user = $student->user;

    $this->actingAs(sarprasUser(['student.edit']))
        ->post(route('students.toggle-account', $student))
        ->assertRedirect();

    expect($user->fresh()->is_active)->toBeTrue();

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'email' => 'std-00099',
        'password' => User::DEFAULT_STUDENT_PASSWORD,
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);

    $this->get(route('dashboard'))
        ->assertRedirect(route('security.edit'));

    $this->put(route('user-password.update'), [
        'current_password' => User::DEFAULT_STUDENT_PASSWORD,
        'password' => 'password-baru-123',
        'password_confirmation' => 'password-baru-123',
    ])->assertRedirect();

    expect($user->fresh()->must_change_password)->toBeFalse();

    $this->get(route('dashboard'))->assertOk();
});

test('registration rejects duplicate NIS/NIM or email', function () {
    $student = Student::factory()->create(['student_number' => 'STD-00042', 'email' => 'budi@example.com']);

    $this->post(route('register.store'), [
        'student_number' => 'STD-00042',
        'name' => 'Lain',
        'email' => 'lain@example.com',
        'phone' => '081200000001',
    ])->assertSessionHasErrors('student_number');

    $this->post(route('register.store'), [
        'student_number' => 'STD-00043',
        'name' => 'Lain',
        'email' => 'budi@example.com',
        'phone' => '081200000002',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('registration requires student data and email', function () {
    $this->post(route('register.store'), [])
        ->assertSessionHasErrors(['student_number', 'name', 'email', 'phone']);

    $this->assertGuest();
});
