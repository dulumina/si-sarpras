<?php

use App\Models\Student;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

test('guests are redirected to login when visiting students', function () {
    $this->get(route('students.index'))->assertRedirect(route('login'));
});

test('users without permission cannot view students', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('students.index'))->assertForbidden();
});

test('students index can be rendered', function () {
    $user = sarprasUser(['student.view']);
    Student::factory()->count(3)->create();

    $response = $this->actingAs($user)->get(route('students.index'));

    $response->assertOk()->assertInertia(fn ($assert) => $assert
        ->component('sarpras/students/index')
        ->has('students', 3)
    );
});

test('student can be created and login account is created automatically', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $user = sarprasUser(['student.create']);

    $this->actingAs($user)->post(route('students.store'), [
        'student_number' => 'STD-00001',
        'name' => 'Budi Santoso',
        'class_name' => 'XII-A',
        'email' => 'budi@example.com',
        'phone' => '08123456789',
    ])->assertRedirect(route('students.index'));

    $student = Student::query()->where('student_number', 'STD-00001')->firstOrFail();
    $account = User::query()->where('email', 'budi@example.com')->firstOrFail();

    expect($account->student_id)->toBe($student->id)
        ->and($account->is_active)->toBeTrue()
        ->and($account->must_change_password)->toBeTrue()
        ->and($account->hasRole('mahasiswa'))->toBeTrue();
    $this->assertTrue(Hash::check(User::DEFAULT_STUDENT_PASSWORD, $account->password));
});

test('student number and email must be unique', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $user = sarprasUser(['student.create']);
    Student::factory()->create(['student_number' => 'STD-00001', 'email' => 'ada@example.com']);

    $this->actingAs($user)->post(route('students.store'), [
        'student_number' => 'STD-00001',
        'name' => 'Lainnya',
        'email' => 'baru@example.com',
    ])->assertSessionHasErrors('student_number');

    $this->actingAs($user)->post(route('students.store'), [
        'student_number' => 'STD-00002',
        'name' => 'Lainnya',
        'email' => 'ada@example.com',
    ])->assertSessionHasErrors('email');
});

test('student can be updated and linked account is synced', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $user = sarprasUser(['student.edit']);
    $student = Student::factory()->create(['email' => 'lama@example.com']);
    $account = User::factory()->create([
        'name' => $student->name,
        'email' => $student->email,
        'student_id' => $student->id,
        'is_active' => true,
    ]);

    $this->actingAs($user)->put(route('students.update', $student), [
        'student_number' => $student->student_number,
        'name' => 'Nama Baru',
        'class_name' => 'XI-B',
        'email' => 'baru@example.com',
        'phone' => '081299999999',
        'is_active' => false,
    ])->assertRedirect(route('students.index'));

    $this->assertDatabaseHas('students', [
        'id' => $student->id,
        'name' => 'Nama Baru',
        'email' => 'baru@example.com',
        'is_active' => false,
    ]);
    $this->assertDatabaseHas('users', [
        'id' => $account->id,
        'name' => 'Nama Baru',
        'email' => 'baru@example.com',
    ]);
});

test('student can be deleted with linked account', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $user = sarprasUser(['student.delete']);
    $student = Student::factory()->create();
    $account = User::factory()->create(['student_id' => $student->id, 'email' => $student->email]);

    $this->actingAs($user)->delete(route('students.destroy', $student));

    $this->assertDatabaseMissing('students', ['id' => $student->id]);
    $this->assertDatabaseMissing('users', ['id' => $account->id]);
});

test('students can be imported from csv and accounts are created', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $user = sarprasUser(['student.create']);
    $csv = 'student_number,name,class_name,email,phone
STD-00001,Budi,XII-A,budi@example.com,0812
STD-00002,Siti,XII-B,siti@example.com,0813
';
    $file = UploadedFile::fake()->createWithContent('students.csv', $csv);

    $response = $this->actingAs($user)->post(route('students.import'), [
        'file' => $file,
    ]);

    $response->assertRedirect(route('students.index'));
    $this->assertDatabaseHas('students', ['student_number' => 'STD-00001', 'email' => 'budi@example.com']);
    $this->assertDatabaseHas('students', ['student_number' => 'STD-00002', 'email' => 'siti@example.com']);

    $budi = User::query()->where('email', 'budi@example.com')->firstOrFail();
    expect($budi->hasRole('mahasiswa'))->toBeTrue()
        ->and($budi->is_active)->toBeTrue()
        ->and($budi->must_change_password)->toBeTrue();
});

test('student import upserts by student number and syncs account', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $user = sarprasUser(['student.create']);
    $student = Student::factory()->create(['student_number' => 'STD-00001', 'name' => 'Lama', 'email' => 'lama@example.com']);
    User::factory()->create(['student_id' => $student->id, 'email' => 'lama@example.com', 'name' => 'Lama']);

    $csv = 'student_number,name,class_name,email,phone
STD-00001,Baru,XII-A,baru@example.com,081299999999
';
    $file = UploadedFile::fake()->createWithContent('students.csv', $csv);

    $this->actingAs($user)->post(route('students.import'), ['file' => $file]);

    $this->assertDatabaseHas('students', ['student_number' => 'STD-00001', 'name' => 'Baru', 'email' => 'baru@example.com']);
    $this->assertDatabaseHas('users', ['student_id' => $student->id, 'name' => 'Baru', 'email' => 'baru@example.com']);
    $this->assertDatabaseCount('students', 1);
});

test('student import requires valid header', function () {
    $user = sarprasUser(['student.create']);
    $csv = "nomor,nama\n1,Budi\n";
    $file = UploadedFile::fake()->createWithContent('students.csv', $csv);

    $this->actingAs($user)->post(route('students.import'), ['file' => $file])
        ->assertRedirect();

    expect(session('inertia.flash_data.toast.type'))->toBe('error');
    $this->assertDatabaseCount('students', 0);
});

test('account password can be reset to default from student menu', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $user = sarprasUser(['student.edit']);
    $student = Student::factory()->create(['email' => 'siswa@example.com']);
    $account = User::factory()->create([
        'name' => $student->name,
        'email' => $student->email,
        'student_id' => $student->id,
        'password' => 'password-lama-123',
        'must_change_password' => false,
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->post(route('students.reset-password', $student))
        ->assertRedirect();

    $account->refresh();
    expect($account->must_change_password)->toBeTrue();
    $this->assertTrue(Hash::check(User::DEFAULT_STUDENT_PASSWORD, $account->password));
});

test('account can be activated and deactivated from student menu', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $user = sarprasUser(['student.edit']);
    $student = Student::factory()->create(['email' => 'siswa@example.com']);
    $account = User::factory()->create([
        'name' => $student->name,
        'email' => $student->email,
        'student_id' => $student->id,
        'is_active' => false,
    ]);

    $this->actingAs($user)
        ->post(route('students.toggle-account', $student))
        ->assertRedirect();
    expect($account->fresh()->is_active)->toBeTrue();

    $this->actingAs($user)
        ->post(route('students.toggle-account', $student))
        ->assertRedirect();
    expect($account->fresh()->is_active)->toBeFalse();
});

test('mahasiswa cannot access unit menu or unit list', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $student = Student::factory()->create(['email' => 'mahasiswa@example.com']);
    $user = User::factory()->create([
        'name' => $student->name,
        'email' => $student->email,
        'student_id' => $student->id,
        'is_active' => true,
    ]);
    $user->assignRole('mahasiswa');

    expect($user->can('unit.view'))->toBeFalse();

    $this->actingAs($user)->get(route('units.index'))->assertForbidden();
});

test('users without create permission cannot store students', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $user = sarprasUser(['student.view']);

    $this->actingAs($user)->post(route('students.store'), [
        'student_number' => 'STD-00001',
        'name' => 'Budi',
        'email' => 'budi@example.com',
    ])->assertForbidden();
});
