<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAnnouncementRequest;
use App\Models\Announcement;
use App\Models\Course;
use App\Notifications\NewAnnouncementNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;

class AnnouncementController extends Controller
{
    /**
     * Menyimpan pengumuman baru untuk suatu mata kuliah dan menyiarkan notifikasi ke mahasiswa terdaftar.
     */
    public function store(StoreAnnouncementRequest $request, Course $course)
    {
        $user = $this->syncAuthUser();

        Gate::authorize('create', [Announcement::class, $course]);

        $validated = $request->validated();

        $announcement = Announcement::create([
            'course_id' => $course->id,
            'user_id'   => $user->id,
            'title'     => $validated['title'],
            'content'   => $validated['content'],
            'is_pinned' => $request->boolean('is_pinned'),
        ]);

        $students = $course->students()->get();
        if ($students->isNotEmpty()) {
            Notification::send($students, new NewAnnouncementNotification($announcement));
        }

        return redirect()
            ->route('mata-kuliah.show', ['course' => $course->id, 'tab' => 'pengumuman'])
            ->with('success', 'Pengumuman berhasil dipublikasikan dan dikirim ke seluruh peserta kelas.');
    }

    /**
     * Menghapus pengumuman mata kuliah (Admin atau Dosen pengampu).
     */
    public function destroy(Announcement $announcement)
    {
        $this->syncAuthUser();

        $announcement->loadMissing('course');
        Gate::authorize('delete', $announcement);

        $courseId = $announcement->course_id;
        $announcement->delete();

        return redirect()
            ->route('mata-kuliah.show', ['course' => $courseId, 'tab' => 'pengumuman'])
            ->with('success', 'Pengumuman berhasil dihapus.');
    }
}
