<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Assignment extends Model
{
    use HasFactory;

    /**
     * MINGGU 11 (Optimisasi Performa - Shabrina Putri Azzahra):
     * Pembersihan cache otomatis (Cache Invalidation) saat data tugas berubah atau dihapus.
     * Membersihkan cache dosen, mahasiswa di mata kuliah tersebut, dan admin.
     */
    protected static function booted(): void
    {
        $clearRelatedCaches = function (Assignment $assignment) {
            Cache::forget("dashboard.stats.user.{$assignment->created_by}");

            if ($assignment->course_id) {
                Cache::forget("course.{$assignment->course_id}.stats");

                $course = $assignment->relationLoaded('course')
                    ? $assignment->course
                    : Course::find($assignment->course_id);

                if ($course) {
                    $studentIds = $course->students()->pluck('users.id');
                    foreach ($studentIds as $studentId) {
                        Cache::forget("dashboard.stats.user.{$studentId}");
                    }
                }
            }

            foreach (User::where('role', 'admin')->pluck('id') as $adminId) {
                Cache::forget("dashboard.stats.user.{$adminId}");
            }
        };

        static::saved($clearRelatedCaches);
        static::deleted($clearRelatedCaches);

        static::deleting(function (Assignment $assignment) {
            // MINGGU 13 Fix: Pembersihan berkas fisik submission tugas saat tugas dihapus (anti-orphaned files)
            $assignment->loadMissing('submissions');
            foreach ($assignment->submissions as $sub) {
                if ($sub->file_path && Storage::disk('local')->exists($sub->file_path)) {
                    Storage::disk('local')->delete($sub->file_path);
                }
            }
        });
    }

    protected $fillable = [
        'course_id',
        'created_by',
        'title',
        'instructions',
        'due_at',
        'max_score',
        'allow_late',
        'status',
        'week_number',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'max_score' => 'decimal:2',
            'allow_late' => 'boolean',
        ];
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }

    /**
     * Semua nilai untuk tugas ini melalui submission.
     * Sesuai spec §4.3: hasManyThrough(Grade, Submission).
     */
    public function grades()
    {
        return $this->hasManyThrough(Grade::class, Submission::class);
    }
}
