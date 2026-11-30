<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class CourseController extends Controller
{
    // Menampilkan daftar mata kuliah dari database dengan scoping peran ketat, pencarian, filter, dan pagination.
    public function index(Request $request)
    {
        $user = $this->syncAuthUser();
        abort_unless($user, 403, 'Akses Ditolak.');

        // Penyaringan ketat di level query sesuai peran login (Spec §2.1 F4 & Modul 7.1)
        $query = (match ($user->role) {
            'admin' => Course::query(),
            'dosen' => Course::where('lecturer_id', $user->id),
            'mahasiswa' => $user->courses(),
            default => abort(403, 'Peran pengguna tidak dikenali.'),
        })->with('lecturer');

        $courses = $query
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('name', 'like', '%'.$request->q.'%')
                        ->orWhere('code', 'like', '%'.$request->q.'%');
                });
            })
            ->when($request->filled('status'), fn ($query) =>
                $query->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('courses.index', compact('courses'));
    }

    // Menampilkan detail satu mata kuliah berdasarkan model Course (Route Model Binding).
    public function show(Course $course)
    {
        $user = $this->syncAuthUser();
        $role = $user?->role ?? (app()->environment(['local', 'testing']) ? session('demo_role', 'mahasiswa') : 'mahasiswa');

        // Otorisasi via CoursePolicy di Laravel 12
        Gate::authorize('view', $course);

        $course->load('lecturer');

        $assignments = $course->assignments()
            ->when($role === 'mahasiswa', fn ($q) => $q->where('status', '!=', 'draft'))
            ->with(['course', 'submissions' => function ($q) use ($user, $role) {
                if ($role === 'mahasiswa' && $user) {
                    $q->where('user_id', $user->id)->with('grade');
                } else {
                    $q->with(['student', 'grade']);
                }
            }])
            ->orderBy('due_at')
            ->get();

        $materials = $course->materials()->with('course')->orderBy('created_at', 'desc')->get();
        $studentsQuery = $course->students()->orderBy('name');
        if ($role === 'mahasiswa') {
            $studentsQuery->select('users.id', 'users.name', 'users.nim_nip');
        }
        $students = $studentsQuery->get();

        $availableStudents = in_array($role, ['admin', 'dosen'])
            ? User::where('role', 'mahasiswa')
                ->whereNotIn('id', $students->pluck('id'))
                ->orderBy('name')
                ->get()
            : collect();

        $announcements = $course->announcements()
            ->with('author:id,name')
            ->orderByDesc('is_pinned')
            ->latest()
            ->get();

        return view('courses.show', compact('course', 'assignments', 'materials', 'students', 'availableStudents', 'announcements'));
    }

    // Menampilkan form untuk menambahkan mata kuliah (Hanya Admin).
    public function create()
    {
        $this->syncAuthUser();
        Gate::authorize('create', Course::class);

        $lecturers = User::where('role', 'dosen')->get();

        return view('courses.create', compact('lecturers'));
    }

    // Menyimpan mata kuliah baru ke database menggunakan Form Request dan pola PRG.
    public function store(StoreCourseRequest $request)
    {
        $this->syncAuthUser();
        Gate::authorize('create', Course::class);

        Course::create($request->validated());

        return redirect()
            ->route('mata-kuliah.index')
            ->with('success', 'Mata kuliah berhasil ditambahkan.');
    }

    // Menampilkan form untuk mengubah mata kuliah (Admin atau Dosen Pengampu MK bersangkutan).
    public function edit(Course $course)
    {
        $this->syncAuthUser();
        Gate::authorize('update', $course);

        $lecturers = User::where('role', 'dosen')->get();

        return view('courses.edit', compact('course', 'lecturers'));
    }

    // Memperbarui data mata kuliah di database menggunakan Form Request dan pola PRG.
    public function update(UpdateCourseRequest $request, Course $course)
    {
        $this->syncAuthUser();
        Gate::authorize('update', $course);

        $course->update($request->validated());

        return redirect()
            ->route('mata-kuliah.index')
            ->with('success', 'Mata kuliah berhasil diperbarui.');
    }

    // Menghapus mata kuliah dari database menggunakan pola PRG (Hanya Admin).
    public function destroy(Course $course)
    {
        $this->syncAuthUser();
        Gate::authorize('delete', $course);

        // MINGGU 13 Review Fix (Tanggapan Review Nova - Kelompok 05):
        // 1. Bungkus eksekusi penghapusan dalam DB::transaction untuk menjamin integritas atomik
        // 2. Pembersihan berkas fisik privat dipindahkan ke model event Course::deleting (anti-orphaned files)
        DB::transaction(function () use ($course) {
            $course->delete();
        });

        return redirect()
            ->route('mata-kuliah.index')
            ->with('success', 'Mata kuliah berhasil dihapus.');
    }

    // Mendaftarkan mahasiswa ke mata kuliah (Admin & Dosen Pengampu)
    public function enroll(Request $request, Course $course)
    {
        $this->syncAuthUser();
        Gate::authorize('update', $course);

        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $student = User::where('id', $request->user_id)
            ->where('role', 'mahasiswa')
            ->firstOrFail();

        $course->students()->syncWithoutDetaching([
            $student->id => ['enrolled_at' => now()],
        ]);

        return redirect()
            ->route('mata-kuliah.show', ['course' => $course->id, 'tab' => 'mahasiswa'])
            ->with('success', "Mahasiswa {$student->name} berhasil didaftarkan ke mata kuliah.");
    }

    // Mengeluarkan mahasiswa dari mata kuliah (Admin & Dosen Pengampu)
    public function unenroll(Course $course, User $student)
    {
        $this->syncAuthUser();
        Gate::authorize('update', $course);

        $course->students()->detach($student->id);

        return redirect()
            ->route('mata-kuliah.show', ['course' => $course->id, 'tab' => 'mahasiswa'])
            ->with('success', "Mahasiswa {$student->name} berhasil dikeluarkan dari mata kuliah.");
    }
}
