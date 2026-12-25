<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    /**
     * Display a listing of students.
     */
    public function index(Request $request): Response
    {
        $search = $request->get('search', '');
        $perPage = (int) $request->get('perPage', 10);

        $students = Student::query()
            ->with('user:id,student_id,is_active')
            ->when($search, fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('student_number', 'like', "%{$search}%")
                    ->orWhere('class_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate($perPage)
            ->through(fn (Student $student) => [
                'id' => $student->id,
                'student_number' => $student->student_number,
                'name' => $student->name,
                'class_name' => $student->class_name,
                'email' => $student->email,
                'phone' => $student->phone,
                'is_active' => $student->is_active,
                'account_active' => $student->user?->is_active,
                'created_at' => $student->created_at->format('Y-m-d H:i:s'),
            ]);

        return Inertia::render('sarpras/students/index', [
            'students' => $students->items(),
            'total' => $students->total(),
            'page' => $students->currentPage(),
            'perPage' => $students->perPage(),
            'search' => $search,
        ]);
    }

    /**
     * Show the form for creating a student.
     */
    public function create(): Response
    {
        return Inertia::render('sarpras/students/create');
    }

    /**
     * Store a newly created student and its login account.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_number' => 'required|string|max:50|unique:students,student_number',
            'name' => 'required|string|max:255',
            'class_name' => 'nullable|string|max:100',
            'email' => 'required|email|max:255|unique:students,email|unique:users,email',
            'phone' => 'nullable|string|max:30',
        ]);

        DB::transaction(function () use ($validated): void {
            $student = Student::create($validated);
            $this->createStudentAccount($student);
        });

        return redirect()->route('students.index')->with('success', 'Data siswa dan akun login berhasil dibuat. Akun aktif dengan password awal default (sampaikan ke mahasiswa secara langsung).');
    }

    /**
     * Show the form for editing a student.
     */
    public function edit(Student $student): Response
    {
        return Inertia::render('sarpras/students/edit', [
            'student' => [
                'id' => $student->id,
                'student_number' => $student->student_number,
                'name' => $student->name,
                'class_name' => $student->class_name,
                'email' => $student->email,
                'phone' => $student->phone,
                'is_active' => $student->is_active,
            ],
        ]);
    }

    /**
     * Update the specified student.
     */
    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'student_number' => ['required', 'string', 'max:50', Rule::unique('students', 'student_number')->ignore($student->id)],
            'name' => 'required|string|max:255',
            'class_name' => 'nullable|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('students', 'email')->ignore($student->id), Rule::unique('users', 'email')->ignore($student->user?->id)],
            'phone' => 'nullable|string|max:30',
            'is_active' => 'boolean',
        ]);

        $student->update($validated);

        $user = $student->user;
        if ($user) {
            $user->update([
                'name' => $student->name,
                'email' => $student->email,
            ]);
        } else {
            $this->createStudentAccount($student);
        }

        return redirect()->route('students.index')->with('success', 'Data berhasil diperbarui.');
    }

    /**
     * Delete the student and its linked account.
     */
    public function destroy(Student $student): RedirectResponse
    {
        DB::transaction(function () use ($student): void {
            User::query()->where('student_id', $student->id)->delete();
            $student->delete();
        });

        return redirect()->route('students.index')->with('success', 'Data berhasil dihapus.');
    }

    /**
     * Reset a student's account password to the default.
     */
    public function resetAccountPassword(Student $student): RedirectResponse
    {
        $user = $student->user;

        if (! $user) {
            return redirect()->back()->with('error', 'Siswa ini belum memiliki akun login.');
        }

        $user->update([
            'password' => User::DEFAULT_STUDENT_PASSWORD,
            'must_change_password' => true,
        ]);

        return redirect()->back()->with('success', 'Password akun berhasil direset ke password awal default. Sampaikan ke mahasiswa secara langsung.');
    }

    /**
     * Activate or deactivate a student's login account.
     */
    public function toggleAccount(Student $student): RedirectResponse
    {
        $user = $student->user;

        if (! $user) {
            $this->createStudentAccount($student);

            return redirect()->back()->with('success', 'Akun login berhasil dibuat dan diaktifkan.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return redirect()->back()->with('success', $user->is_active ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.');
    }

    /**
     * Show the import form.
     */
    public function importForm(): Response
    {
        return Inertia::render('sarpras/students/import');
    }

    /**
     * Download a CSV template for student import.
     */
    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['student_number', 'name', 'class_name', 'email', 'phone']);
            fputcsv($handle, ['STD-00001', 'Budi Santoso', 'XII-A', 'budi@example.com', '08123456789']);
            fclose($handle);
        }, 'template-siswa.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Import students from a CSV file.
     */
    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);

            return redirect()->back()->with('error', 'File CSV kosong.');
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);
        $required = ['student_number', 'name', 'email'];
        foreach ($required as $column) {
            if (! in_array($column, $header, true)) {
                fclose($handle);

                return redirect()->back()->with('error', "Kolom wajib '{$column}' tidak ditemukan di header CSV.");
            }
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            $rowNum = 1;
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }
                $data = [];
                foreach ($header as $i => $key) {
                    $data[$key] = isset($row[$i]) ? trim((string) $row[$i]) : null;
                }

                $number = $data['student_number'] ?? '';
                $name = $data['name'] ?? '';
                $email = $data['email'] ?? '';
                if ($number === '' || $name === '' || $email === '') {
                    $skipped++;
                    $errors[] = "Baris {$rowNum}: student_number, name, dan email wajib diisi.";

                    continue;
                }

                $emailOwner = User::query()->whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
                $student = Student::query()->where('student_number', $number)->first();
                if ($emailOwner && $emailOwner->student_id !== $student?->id) {
                    $skipped++;
                    $errors[] = "Baris {$rowNum}: email sudah dipakai akun lain.";

                    continue;
                }

                $payload = [
                    'student_number' => $number,
                    'name' => $name,
                    'class_name' => ($data['class_name'] ?? null) ?: null,
                    'email' => $email,
                    'phone' => ($data['phone'] ?? null) ?: null,
                    'is_active' => true,
                ];

                if ($student) {
                    $student->update($payload);
                    $user = $student->user;
                    if ($user) {
                        $user->update(['name' => $name, 'email' => $email]);
                    } else {
                        $this->createStudentAccount($student);
                    }
                    $updated++;
                } else {
                    $student = Student::create($payload);
                    $this->createStudentAccount($student);
                    $created++;
                }
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);

            return redirect()->back()->with('error', 'Import gagal: '.$e->getMessage());
        }

        fclose($handle);

        $message = "Import selesai: {$created} baru, {$updated} diperbarui, {$skipped} dilewati. Akun baru aktif dengan password awal default (sampaikan ke mahasiswa secara langsung).";
        if ($errors) {
            $message .= ' '.implode(' ', array_slice($errors, 0, 3));
        }

        return redirect()->route('students.index')->with('success', $message);
    }

    /**
     * Create a login account for a student.
     */
    private function createStudentAccount(Student $student): User
    {
        $user = User::create([
            'name' => $student->name,
            'email' => $student->email,
            'password' => User::DEFAULT_STUDENT_PASSWORD,
            'student_id' => $student->id,
            'email_verified_at' => now(),
            'is_active' => true,
            'must_change_password' => true,
        ]);

        $user->assignRole('mahasiswa');

        return $user;
    }
}
