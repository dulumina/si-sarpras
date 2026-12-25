<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Student;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered student / mahasiswa user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $number = Str::lower(trim((string) ($input['student_number'] ?? '')));
        $student = $number === ''
            ? null
            : Student::query()->whereRaw('LOWER(student_number) = ?', [$number])->first();

        Validator::make($input, [
            'student_number' => [
                'required', 'string', 'max:50',
                function (string $attribute, mixed $value, Closure $fail) use ($student): void {
                    if (! $student) {
                        $fail('NIS/NIM tidak ditemukan pada data siswa & mahasiswa.');

                        return;
                    }

                    if (User::query()->where('student_id', $student->id)->exists()) {
                        $fail('Akun untuk NIS/NIM ini sudah terdaftar.');
                    }
                },
            ],
            'email' => [
                ...$this->emailRules(),
                function (string $attribute, mixed $value, Closure $fail) use ($student): void {
                    if ($student?->email && Str::lower($student->email) !== Str::lower((string) $value)) {
                        $fail('Email harus sesuai dengan data siswa & mahasiswa.');
                    }
                },
            ],
            'password' => $this->passwordRules(),
        ])->validate();

        return User::create([
            'name' => $student->name,
            'email' => $input['email'],
            'password' => $input['password'],
            'student_id' => $student->id,
            'email_verified_at' => now(),
            'is_active' => false,
        ]);
    }
}
