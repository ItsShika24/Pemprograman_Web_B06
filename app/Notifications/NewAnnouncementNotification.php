<?php

namespace App\Notifications;

use App\Models\Announcement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi broadcast untuk mahasiswa terdaftar ketika dosen menerbitkan pengumuman kelas.
 * Berjalan asinkron via database queue.
 */
class NewAnnouncementNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Announcement $announcement) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $this->announcement->loadMissing(['course', 'author']);

        $courseName = $this->announcement->course?->name ?? 'Mata Kuliah';
        $authorName = $this->announcement->author?->name ?? 'Dosen Pengampu';

        return [
            'announcement_id' => $this->announcement->id,
            'course_id'       => $this->announcement->course_id,
            'course_name'     => $courseName,
            'title'           => $this->announcement->title,
            'author_name'     => $authorName,
            'type'            => 'announcement_created',
            'message'         => "Pengumuman baru '{$this->announcement->title}' pada {$courseName} oleh {$authorName}.",
            'url'             => route('mata-kuliah.show', [
                'course' => $this->announcement->course_id,
                'tab'    => 'pengumuman',
            ], false),
        ];
    }
}
