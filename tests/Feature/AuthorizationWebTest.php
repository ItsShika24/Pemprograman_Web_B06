<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthorizationWebTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_student_cannot_view_another_student_submission_prevents_idor(): void
    {
        $dosen = User::factory()->dosen()->create();
        $studentA = User::factory()->mahasiswa()->create();
        $studentB = User::factory()->mahasiswa()->create();

        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);
        $assignment = Assignment::factory()->create([
            'course_id'  => $course->id,
            'created_by' => $dosen->id,
            'status'     => 'active',
        ]);

        $submissionA = Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id'       => $studentA->id,
        ]);

        // Student A can view their own submission
        $responseA = $this->actingAs($studentA)->get(route('submissions.show', $submissionA));
        $responseA->assertStatus(200);

        // IDOR Test: Student B attempts to access Student A's submission -> MUST RETURN 403
        $responseB = $this->actingAs($studentB)->get(route('submissions.show', $submissionA));
        $responseB->assertStatus(403);
    }

    public function test_dosen_cannot_edit_another_dosen_course(): void
    {
        $dosen1 = User::factory()->dosen()->create();
        $dosen2 = User::factory()->dosen()->create();

        $course1 = Course::factory()->create(['lecturer_id' => $dosen1->id]);

        // Dosen 2 tries to access edit form of Dosen 1's course -> MUST RETURN 403
        $response = $this->actingAs($dosen2)->get(route('mata-kuliah.edit', $course1));
        $response->assertStatus(403);

        // Dosen 2 tries to PUT update to Dosen 1's course -> MUST RETURN 403
        $updateResponse = $this->actingAs($dosen2)->put(route('mata-kuliah.update', $course1), [
            'code'        => $course1->code,
            'name'        => 'Hacked Title',
            'sks'         => 3,
            'lecturer_id' => $dosen2->id,
            'status'      => 'active',
        ]);
        $updateResponse->assertStatus(403);
    }

    public function test_student_cannot_access_create_course_page(): void
    {
        $student = User::factory()->mahasiswa()->create();

        $response = $this->actingAs($student)->get(route('mata-kuliah.create'));
        $response->assertStatus(403);
    }

    public function test_student_cannot_grade_submission(): void
    {
        $dosen = User::factory()->dosen()->create();
        $studentA = User::factory()->mahasiswa()->create();
        $studentB = User::factory()->mahasiswa()->create();

        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);
        $assignment = Assignment::factory()->create([
            'course_id'  => $course->id,
            'created_by' => $dosen->id,
        ]);

        $submissionA = Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id'       => $studentA->id,
        ]);

        // Student B tries to grade Student A's submission -> MUST RETURN 403
        $response = $this->actingAs($studentB)->post(route('submissions.grade', $submissionA), [
            'score'    => 100,
            'feedback' => 'Curang',
        ]);

        $response->assertStatus(403);
    }

    public function test_student_cannot_view_draft_assignment(): void
    {
        $dosen = User::factory()->dosen()->create();
        $student = User::factory()->mahasiswa()->create();

        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        $draftAssignment = Assignment::factory()->create([
            'course_id'  => $course->id,
            'created_by' => $dosen->id,
            'status'     => 'draft',
        ]);

        $response = $this->actingAs($student)->get(route('tugas.show', $draftAssignment));
        $response->assertStatus(403);
    }

    public function test_non_admin_cannot_access_user_management(): void
    {
        $dosen = User::factory()->dosen()->create();
        $student = User::factory()->mahasiswa()->create();

        $this->actingAs($dosen)->get(route('pengguna.index'))->assertStatus(403);
        $this->actingAs($student)->get(route('pengguna.index'))->assertStatus(403);
    }

    public function test_admin_and_lecturer_owner_can_enroll_student_to_course(): void
    {
        $admin = User::factory()->admin()->create();
        $dosen = User::factory()->dosen()->create();
        $student = User::factory()->mahasiswa()->create();
        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);

        // Dosen owner can enroll student
        $response = $this->actingAs($dosen)->post(route('mata-kuliah.enroll', $course), [
            'user_id' => $student->id,
        ]);
        $response->assertSessionHas('success');
        $this->assertTrue($course->students()->whereKey($student->id)->exists());

        // Admin can unenroll student
        $unenrollResponse = $this->actingAs($admin)->delete(route('mata-kuliah.unenroll', [$course, $student]));
        $unenrollResponse->assertSessionHas('success');
        $this->assertFalse($course->students()->whereKey($student->id)->exists());
    }

    public function test_other_lecturer_and_student_cannot_enroll_student(): void
    {
        $dosen1 = User::factory()->dosen()->create();
        $dosen2 = User::factory()->dosen()->create();
        $studentA = User::factory()->mahasiswa()->create();
        $studentB = User::factory()->mahasiswa()->create();
        $course = Course::factory()->create(['lecturer_id' => $dosen1->id]);

        // Other dosen cannot enroll
        $this->actingAs($dosen2)->post(route('mata-kuliah.enroll', $course), [
            'user_id' => $studentA->id,
        ])->assertStatus(403);

        // Student cannot enroll
        $this->actingAs($studentB)->post(route('mata-kuliah.enroll', $course), [
            'user_id' => $studentA->id,
        ])->assertStatus(403);
    }

    public function test_role_is_not_mass_assignable_on_user(): void
    {
        $user = new User([
            'name'     => 'Testing User',
            'email'    => 'testmass@kampuslms.test',
            'role'     => 'admin', // Injected role
            'password' => 'secret123',
        ]);

        // 'role' should NOT be filled by mass assignment
        $this->assertNull($user->role);
    }

    public function test_enrolled_student_can_submit_active_assignment(): void
    {
        Storage::fake('local');

        $dosen = User::factory()->dosen()->create();
        $student = User::factory()->mahasiswa()->create();
        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        $assignment = Assignment::factory()->create([
            'course_id'    => $course->id,
            'created_by'   => $dosen->id,
            'status'       => 'active',
            'due_at'       => now()->addDays(5),
            'allow_late'   => false,
        ]);

        $file = UploadedFile::fake()->createWithContent('jawaban.pdf', "%PDF-1.4\nKumpulan tugas.");

        $response = $this->actingAs($student)->post(route('tugas.submit', $assignment), [
            'file' => $file,
            'note' => 'Jawaban tugas saya.',
        ]);

        $response->assertRedirect(route('tugas.show', $assignment));
        $this->assertDatabaseHas('submissions', [
            'assignment_id' => $assignment->id,
            'user_id'       => $student->id,
            'original_name' => 'jawaban.pdf',
            'note'          => 'Jawaban tugas saya.',
        ]);
    }

    public function test_unenrolled_student_cannot_submit_assignment_prevents_idor(): void
    {
        $dosen = User::factory()->dosen()->create();
        $student = User::factory()->mahasiswa()->create();
        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);
        // Student is NOT enrolled

        $assignment = Assignment::factory()->create([
            'course_id'  => $course->id,
            'created_by' => $dosen->id,
            'status'     => 'active',
            'due_at'     => now()->addDays(5),
        ]);

        $response = $this->actingAs($student)->post(route('tugas.submit', $assignment), [
            'note' => 'I should not be able to submit this.',
        ]);

        $response->assertStatus(403);
    }

    public function test_non_admin_cannot_delete_course(): void
    {
        $dosen = User::factory()->dosen()->create();
        $student = User::factory()->mahasiswa()->create();
        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);

        // Dosen cannot delete course -> MUST RETURN 403
        $this->actingAs($dosen)->delete(route('mata-kuliah.destroy', $course))->assertStatus(403);

        // Student cannot delete course -> MUST RETURN 403
        $this->actingAs($student)->delete(route('mata-kuliah.destroy', $course))->assertStatus(403);

        // Course should still exist in database
        $this->assertDatabaseHas('courses', ['id' => $course->id]);
    }

    public function test_dosen_dilarang_membuat_mata_kuliah(): void
    {
        $dosen = User::factory()->dosen()->create();

        $this->actingAs($dosen)
            ->get(route('mata-kuliah.create'))
            ->assertForbidden();

        $this->actingAs($dosen)
            ->post(route('mata-kuliah.store'), [
                'code'        => 'ILG101',
                'name'        => 'Mata Kuliah Ilegal',
                'sks'         => 3,
                'lecturer_id' => $dosen->id,
                'status'      => 'active',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('courses', ['code' => 'ILG101']);
    }

    public function test_mahasiswa_hanya_melihat_mata_kuliah_yang_diikuti_di_web(): void
    {
        $dosen = User::factory()->dosen()->create();
        $student = User::factory()->mahasiswa()->create();

        $enrolledCourse = Course::factory()->create([
            'lecturer_id' => $dosen->id,
            'name'        => 'MK Diikuti Mahasiswa XYZ',
        ]);
        $otherCourse = Course::factory()->create([
            'lecturer_id' => $dosen->id,
            'name'        => 'MK Rahasia Kelas Lain ABC',
        ]);

        $enrolledCourse->students()->attach($student->id, ['enrolled_at' => now()]);

        $response = $this->actingAs($student)->get(route('mata-kuliah.index'));

        $response->assertOk()
            ->assertSee('MK Diikuti Mahasiswa XYZ')
            ->assertDontSee('MK Rahasia Kelas Lain ABC');
    }

    public function test_mahasiswa_dapat_membuka_halaman_rekap_nilai_tanpa_lazy_loading_error(): void
    {
        $dosen = User::factory()->dosen()->create(['name' => 'Dosen Pengampu Rekap']);
        $student = User::factory()->mahasiswa()->create();

        $course = Course::factory()->create([
            'lecturer_id' => $dosen->id,
            'name'        => 'Rekayasa Keamanan Web',
        ]);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        $response = $this->actingAs($student)->get(route('grades.index'));

        $response->assertOk()
            ->assertSee('Rekayasa Keamanan Web')
            ->assertSee('Dosen Pengampu Rekap');
    }

    public function test_dosen_lain_dilarang_menilai_submission_via_web(): void
    {
        $dosen1 = User::factory()->dosen()->create();
        $dosen2 = User::factory()->dosen()->create();
        $student = User::factory()->mahasiswa()->create();

        $course = Course::factory()->create(['lecturer_id' => $dosen1->id]);
        $assignment = Assignment::factory()->create([
            'course_id'  => $course->id,
            'created_by' => $dosen1->id,
        ]);
        $submission = Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id'       => $student->id,
        ]);

        $this->actingAs($dosen2)
            ->post(route('submissions.grade', $submission), [
                'score'    => 85,
                'feedback' => 'Bukan dosen pengampu',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('grades', [
            'submission_id' => $submission->id,
        ]);
    }

    public function test_mahasiswa_tidak_terdaftar_dilarang_melihat_detail_mata_kuliah_web(): void
    {
        $dosen = User::factory()->dosen()->create();
        $student = User::factory()->mahasiswa()->create();
        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);

        $this->actingAs($student)
            ->get(route('mata-kuliah.show', $course))
            ->assertForbidden();
    }

    public function test_non_admin_dilarang_eskalasi_role_lewat_http_update_pengguna(): void
    {
        $dosen = User::factory()->dosen()->create();
        $student = User::factory()->mahasiswa()->create();

        $payload = [
            'name'    => 'Privilege Escalation Attempt',
            'email'   => $student->email,
            'nim_nip' => $student->nim_nip,
            'role'    => 'admin',
        ];

        $this->actingAs($student)
            ->put(route('pengguna.update', $student), $payload)
            ->assertForbidden();

        $this->actingAs($dosen)
            ->put(route('pengguna.update', $student), $payload)
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id'   => $student->id,
            'role' => 'mahasiswa',
        ]);
    }
}
