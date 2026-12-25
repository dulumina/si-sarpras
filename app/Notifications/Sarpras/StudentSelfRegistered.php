<?php

namespace App\Notifications\Sarpras;

use App\Models\Student;
use App\Models\User;

class StudentSelfRegistered extends SarprasNotification
{
    public function __construct(User $user, Student $student)
    {
        parent::__construct(
            message: "Mahasiswa baru mendaftar: {$student->name} ({$student->student_number}, {$student->email}). Aktifkan akunnya di menu Siswa & Mahasiswa dan sampaikan password awal secara langsung.",
            url: route('students.index', ['search' => $student->student_number]),
            type: 'student-self-registered',
            context: [
                'user_id' => $user->id,
                'student_id' => $student->id,
                'student_number' => $student->student_number,
            ],
        );
    }
}
