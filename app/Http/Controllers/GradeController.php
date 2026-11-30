<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Grade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GradeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        Gate::authorize('viewAny', Grade::class);

        $validated = $request->validate([
            'course_id' => ['nullable', 'integer'],
        ]);

        // MINGGU 11 (Optimisasi Performa - Shabrina Putri Azzahra):
        // Eager loading bertingkat + pemilihan kolom spesifik untuk mencegah N+1 & hemat memori RAM
        $relations = [
            'lecturer:id,name',
            'assignments' => fn (HasMany $query) => $query->orderBy('due_at'),
            'assignments.submissions' => function (HasMany $query) use ($user): void {
                $query->with([
                    'student:id,name,nim_nip',
                    'grade',
                ]);

                if ($user->role === 'mahasiswa') {
                    $query->where('user_id', $user->id);
                }
            },
        ];

        if ($user->role !== 'mahasiswa') {
            // Batasi kolom hanya id, name, nim_nip untuk mencegah pemborosan alokasi memori RAM
            $relations['students'] = fn (BelongsToMany $query) => $query->select('users.id', 'users.name', 'users.nim_nip')->orderBy('name');
        }

        $courses = match ($user->role) {
            'admin' => Course::query()->with($relations),
            'dosen' => Course::query()
                ->where('lecturer_id', $user->id)
                ->with($relations),
            'mahasiswa' => Course::query()
                ->whereHas('students', fn (Builder $query) => $query->whereKey($user->id))
                ->with($relations),
            default => abort(403, 'Peran pengguna tidak dikenali.'),
        };

        if (! empty($validated['course_id'])) {
            $courses->whereKey($validated['course_id']);
        }

        $courseList = $courses->orderBy('name')->get();

        // MINGGU 13 Review Fix (Tanggapan Review Rifa Kelompok 05):
        // Bentuk lookup map submission keyed by user_id agar pencarian di view bernilai O(1)
        foreach ($courseList as $course) {
            foreach ($course->assignments as $assignment) {
                $assignment->setRelation('submissions', $assignment->submissions->keyBy('user_id'));
            }
        }

        return view('grades.index', [
            'courses' => $courseList,
            'role' => $user->role,
            'selectedCourseId' => $validated['course_id'] ?? null,
        ]);
    }
}
