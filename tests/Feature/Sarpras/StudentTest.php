<?php

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;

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

test('student can be created', function () {
    $user = sarprasUser(['student.create']);

    $this->actingAs($user)->post(route('students.store'), [
        'student_number' => 'STD-00001',
        'name' => 'Budi Santoso',
        'class_name' => 'XII-A',
        'email' => 'budi@example.com',
        'phone' => '08123456789',
    ]);

    $this->assertDatabaseHas('students', [
        'student_number' => 'STD-00001',
        'name' => 'Budi Santoso',
        'is_active' => true,
    ]);
});

test('student number must be unique', function () {
    $user = sarprasUser(['student.create']);
    Student::factory()->create(['student_number' => 'STD-00001']);

    $this->actingAs($user)->post(route('students.store'), [
        'student_number' => 'STD-00001',
        'name' => 'Lainnya',
    ])->assertSessionHasErrors('student_number');
});

test('student can be updated', function () {
    $user = sarprasUser(['student.edit']);
    $student = Student::factory()->create();

    $this->actingAs($user)->put(route('students.update', $student), [
        'student_number' => $student->student_number,
        'name' => 'Nama Baru',
        'class_name' => 'XI-B',
        'email' => null,
        'phone' => null,
        'is_active' => false,
    ]);

    $this->assertDatabaseHas('students', [
        'id' => $student->id,
        'name' => 'Nama Baru',
        'is_active' => false,
    ]);
});

test('student can be deleted', function () {
    $user = sarprasUser(['student.delete']);
    $student = Student::factory()->create();

    $this->actingAs($user)->delete(route('students.destroy', $student));

    $this->assertDatabaseMissing('students', ['id' => $student->id]);
});

test('students can be imported from csv', function () {
    $user = sarprasUser(['student.create']);
    $csv = "student_number,name,class_name,email,phone\nSTD-00001,Budi,XII-A,budi@example.com,0812\nSTD-00002,Siti,XII-B,,\n";
    $file = UploadedFile::fake()->createWithContent('students.csv', $csv);

    $response = $this->actingAs($user)->post(route('students.import'), [
        'file' => $file,
    ]);

    $response->assertRedirect(route('students.index'));
    $this->assertDatabaseHas('students', ['student_number' => 'STD-00001', 'name' => 'Budi']);
    $this->assertDatabaseHas('students', ['student_number' => 'STD-00002', 'name' => 'Siti']);
});

test('student import upserts by student number', function () {
    $user = sarprasUser(['student.create']);
    Student::factory()->create(['student_number' => 'STD-00001', 'name' => 'Lama']);

    $csv = "student_number,name,class_name,email,phone\nSTD-00001,Baru,XII-A,,\n";
    $file = UploadedFile::fake()->createWithContent('students.csv', $csv);

    $this->actingAs($user)->post(route('students.import'), ['file' => $file]);

    $this->assertDatabaseHas('students', ['student_number' => 'STD-00001', 'name' => 'Baru']);
    $this->assertDatabaseCount('students', 1);
});

test('student import requires valid header', function () {
    $user = sarprasUser(['student.create']);
    $csv = "nomor,nama\n1,Budi\n";
    $file = UploadedFile::fake()->createWithContent('students.csv', $csv);

    $this->actingAs($user)->post(route('students.import'), ['file' => $file])
        ->assertSessionHas('error');

    $this->assertDatabaseCount('students', 0);
});

test('users without create permission cannot store students', function () {
    $user = sarprasUser(['student.view']);

    $this->actingAs($user)->post(route('students.store'), [
        'student_number' => 'STD-00001',
        'name' => 'Budi',
    ])->assertForbidden();
});
