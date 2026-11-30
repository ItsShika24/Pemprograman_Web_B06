<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\User;

class AnnouncementPolicy
{
    /**
     * Menentukan apakah pengguna boleh melihat pengumuman tertentu.
     */
    public function view(User $user, Announcement $announcement): bool
    {
        $announcement->loadMissing('course');
        $course = $announcement->course;

        if (! $course) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'dosen') {
            return $course->lecturer_id === $user->id;
        }

        if ($user->role === 'mahasiswa') {
            return $course->students()->whereKey($user->id)->exists();
        }

        return false;
    }

    /**
     * Menentukan apakah pengguna boleh mempublikasikan pengumuman di suatu mata kuliah.
     * Hanya Admin atau Dosen pengampu mata kuliah terkait.
     */
    public function create(User $user, Course $course): bool
    {
        return $user->role === 'admin' || $course->lecturer_id === $user->id;
    }

    /**
     * Menentukan apakah pengguna boleh menghapus pengumuman.
     * Hanya Admin atau Dosen pengampu mata kuliah terkait.
     */
    public function delete(User $user, Announcement $announcement): bool
    {
        $announcement->loadMissing('course');

        return $user->role === 'admin'
            || ($announcement->course && $announcement->course->lecturer_id === $user->id);
    }
}
