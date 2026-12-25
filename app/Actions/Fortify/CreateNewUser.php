<?php

namespace App\Actions\Fortify;

use App\Models\Student;
use App\Models\User;
use App\Notifications\Sarpras\StudentSelfRegistered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    /**
     * Validate and create a newly registered student / mahasiswa account.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'student_number' => ['required', 'string', 'max:50', Rule::unique('students', 'student_number')],
            'name' => ['required', 'string', 'max:255'],
            'class_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('students', 'email'), Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
        ])->validate();

        $user = DB::transaction(function () use ($input): User {
            $student = Student::create([
                'student_number' => trim((string) $input['student_number']),
                'name' => trim((string) $input['name']),
                'class_name' => ($input['class_name'] ?? null) ?: null,
                'email' => trim((string) $input['email']),
                'phone' => ($input['phone'] ?? null) ?: null,
                'is_active' => true,
            ]);

            $user = User::create([
                'name' => $student->name,
                'email' => $student->email,
                'password' => User::DEFAULT_STUDENT_PASSWORD,
                'student_id' => $student->id,
                'email_verified_at' => now(),
                'is_active' => false,
                'must_change_password' => true,
            ]);

            $user->assignRole('mahasiswa');

            return $user;
        });

        $admins = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['admin', 'super-admin']))
            ->get();

        foreach ($admins as $admin) {
            try {
                $admin->notify(new StudentSelfRegistered($user, $user->student));
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim notifikasi pendaftaran mahasiswa: '.$e->getMessage());
            }
        }

        return $user;
    }
}
