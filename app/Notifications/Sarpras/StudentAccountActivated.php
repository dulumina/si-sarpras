<?php

namespace App\Notifications\Sarpras;

use App\Models\Student;
use App\Models\User;

class StudentAccountActivated extends SarprasNotification
{
    public function __construct(User $user, Student $student)
    {
        parent::__construct(
            message: "Akun SI-Sarpras Anda ({$student->name}) sudah aktif. Silakan login lalu ganti password saat pertama masuk. Jika belum tahu password awal, hubungi admin sarpras.",
            url: route('dashboard'),
            type: 'student-account-activated',
            context: [
                'user_id' => $user->id,
                'student_id' => $student->id,
            ],
        );
    }
}
