<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\Student;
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
     * Store a newly created student.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_number' => 'required|string|max:50|unique:students,student_number',
            'name' => 'required|string|max:255',
            'class_name' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
        ]);

        Student::create($validated);

        return redirect()->route('students.index')->with('success', 'Siswa berhasil dibuat.');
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
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'is_active' => 'boolean',
        ]);

        $student->update($validated);

        return redirect()->route('students.index')->with('success', 'Siswa berhasil diperbarui.');
    }

    /**
     * Delete the student, or deactivate when referenced (future-safe).
     */
    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return redirect()->route('students.index')->with('success', 'Siswa berhasil dihapus.');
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
        $required = ['student_number', 'name'];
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
                if ($number === '' || $name === '') {
                    $skipped++;
                    $errors[] = "Baris {$rowNum}: student_number dan name wajib diisi.";

                    continue;
                }

                $payload = [
                    'student_number' => $number,
                    'name' => $name,
                    'class_name' => $data['class_name'] ?? null ?: null,
                    'email' => ($data['email'] ?? null) ?: null,
                    'phone' => ($data['phone'] ?? null) ?: null,
                    'is_active' => true,
                ];

                $existing = Student::where('student_number', $number)->first();
                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                } else {
                    Student::create($payload);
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

        $message = "Import selesai: {$created} baru, {$updated} diperbarui, {$skipped} dilewati.";
        if ($errors) {
            $message .= ' '.implode(' ', array_slice($errors, 0, 3));
        }

        return redirect()->route('students.index')->with('success', $message);
    }
}
