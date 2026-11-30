<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\User;
use App\Notifications\NewAnnouncementNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_dosen_pengampu_dapat_membuat_pengumuman_dan_mengirim_notifikasi_ke_mahasiswa_terdaftar(): void
    {
        Notification::fake();

        $dosen = User::factory()->dosen()->create();
        $enrolledStudent = User::factory()->mahasiswa()->create();
        $unenrolledStudent = User::factory()->mahasiswa()->create();

        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);
        $course->students()->attach($enrolledStudent->id, ['enrolled_at' => now()]);

        $response = $this->actingAs($dosen)->post(route('pengumuman.store', $course), [
            'title'     => 'Perubahan Jadwal Kuliah Minggu 15',
            'content'   => 'Perkuliahan hari Senin dipindahkan ke Ruang Lab 2 pukul 10.00 WITA.',
            'is_pinned' => '1',
        ]);

        $response->assertRedirect(route('mata-kuliah.show', ['course' => $course->id, 'tab' => 'pengumuman']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('announcements', [
            'course_id' => $course->id,
            'user_id'   => $dosen->id,
            'title'     => 'Perubahan Jadwal Kuliah Minggu 15',
            'is_pinned' => true,
        ]);

        Notification::assertSentTo($enrolledStudent, NewAnnouncementNotification::class);
        Notification::assertNotSentTo($unenrolledStudent, NewAnnouncementNotification::class);
    }

    public function test_mahasiswa_terdaftar_dapat_melihat_pengumuman_tanpa_melihat_email_mahasiswa_lain(): void
    {
        $dosen = User::factory()->dosen()->create();
        $student1 = User::factory()->mahasiswa()->create(['email' => 'rahasia-mhs1@kampuslms.test']);
        $student2 = User::factory()->mahasiswa()->create(['email' => 'rahasia-mhs2@kampuslms.test']);

        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);
        $course->students()->attach([
            $student1->id => ['enrolled_at' => now()],
            $student2->id => ['enrolled_at' => now()],
        ]);

        Announcement::create([
            'course_id' => $course->id,
            'user_id'   => $dosen->id,
            'title'     => 'Pengumuman Penting UAS',
            'content'   => 'Pastikan seluruh proyek sudah dideploy sebelum hari H.',
            'is_pinned' => true,
        ]);

        $response = $this->actingAs($student1)->get(route('mata-kuliah.show', $course));

        $response->assertOk()
            ->assertSee('Pengumuman Penting UAS')
            ->assertSee($student2->name)
            ->assertDontSee('rahasia-mhs2@kampuslms.test');
    }

    public function test_dosen_lain_dan_mahasiswa_dilarang_membuat_pengumuman(): void
    {
        $dosenOwner = User::factory()->dosen()->create();
        $otherDosen = User::factory()->dosen()->create();
        $student = User::factory()->mahasiswa()->create();

        $course = Course::factory()->create(['lecturer_id' => $dosenOwner->id]);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        $payload = [
            'title'   => 'Pengumuman Ilegal',
            'content' => 'Konten tidak sah.',
        ];

        $this->actingAs($otherDosen)
            ->post(route('pengumuman.store', $course), $payload)
            ->assertForbidden();

        $this->actingAs($student)
            ->post(route('pengumuman.store', $course), $payload)
            ->assertForbidden();

        $this->assertDatabaseMissing('announcements', ['title' => 'Pengumuman Ilegal']);
    }

    public function test_validasi_gagal_jika_judul_atau_isi_pengumuman_kosong(): void
    {
        $dosen = User::factory()->dosen()->create();
        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);

        $response = $this->actingAs($dosen)->post(route('pengumuman.store', $course), [
            'title'   => '',
            'content' => '',
        ]);

        $response->assertSessionHasErrors(['title', 'content']);
    }

    public function test_dosen_pengampu_dapat_menghapus_pengumuman_dan_dosen_lain_ditolak(): void
    {
        $dosenOwner = User::factory()->dosen()->create();
        $otherDosen = User::factory()->dosen()->create();
        $course = Course::factory()->create(['lecturer_id' => $dosenOwner->id]);

        $announcement = Announcement::create([
            'course_id' => $course->id,
            'user_id'   => $dosenOwner->id,
            'title'     => 'Pengumuman Sementara',
            'content'   => 'Akan dihapus.',
            'is_pinned' => false,
        ]);

        $this->actingAs($otherDosen)
            ->delete(route('pengumuman.destroy', $announcement))
            ->assertForbidden();

        $this->assertDatabaseHas('announcements', ['id' => $announcement->id]);

        $this->actingAs($dosenOwner)
            ->delete(route('pengumuman.destroy', $announcement))
            ->assertRedirect(route('mata-kuliah.show', ['course' => $course->id, 'tab' => 'pengumuman']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
    }
}
