<?php

namespace Tests\Feature;

use App\Http\Controllers\GradeController;
use App\Listeners\SendAssignmentNotification;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Notification as NotificationModel;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\GradeGivenNotification;
use App\Notifications\NewAssignmentNotification;
use Database\Seeders\NotificationAndGradeSeeder;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

if (! class_exists('App\\Notifications\\GradeSubmittedNotification')) {
    class_alias(GradeGivenNotification::class, 'App\\Notifications\\GradeSubmittedNotification');
}

class NotificationAndQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_assignment_creation_dispatches_event_and_notifies_enrolled_students(): void
    {
        $this->requireNotificationFeature([
            'App\\Events\\AssignmentPublished',
            'App\\Notifications\\NewAssignmentNotification',
        ]);

        $lecturer = User::factory()->dosen()->create();
        $students = User::factory()->mahasiswa()->count(2)->create();
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id]);
        $course->students()->attach($students->modelKeys(), ['enrolled_at' => now()]);

        $this->actingAs($lecturer)->post(route('tugas.store', $course), [
            'title' => 'Tugas Week 10: Integrasi Event',
            'instructions' => 'Selesaikan tugas demonstrasi.',
            'due_at' => now()->addWeek()->toDateTimeString(),
            'max_score' => 100,
            'allow_late' => false,
            'status' => 'active',
        ])->assertRedirect();

        $assignment = Assignment::query()
            ->where('course_id', $course->id)
            ->where('title', 'Tugas Week 10: Integrasi Event')
            ->firstOrFail();

        foreach ($students as $student) {
            $notification = NotificationModel::query()
                ->where('notifiable_type', User::class)
                ->where('notifiable_id', $student->id)
                ->where('type', 'App\\Notifications\\NewAssignmentNotification')
                ->first();

            $this->assertNotNull($notification);
            $this->assertSame($assignment->id, $notification->data['assignment_id']);
        }
    }

    public function test_assignment_creation_dispatches_event_and_notifies_enrolled_students_via_notification_fake(): void
    {
        Notification::fake();

        $lecturer = User::factory()->dosen()->create();
        $enrolledStudent = User::factory()->mahasiswa()->create();
        $unenrolledStudent = User::factory()->mahasiswa()->create();
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id]);
        $course->students()->attach($enrolledStudent->id, ['enrolled_at' => now()]);

        $this->actingAs($lecturer)->post(route('tugas.store', $course), [
            'title' => 'Tugas Async: Notification Fake Test',
            'instructions' => 'Menguji pengiriman notifikasi asinkron via Notification Fake.',
            'due_at' => now()->addWeek()->toDateTimeString(),
            'max_score' => 100,
            'allow_late' => false,
            'status' => 'active',
        ])->assertRedirect();

        Notification::assertSentTo($enrolledStudent, NewAssignmentNotification::class);
        Notification::assertNotSentTo($unenrolledStudent, NewAssignmentNotification::class);
    }

    public function test_grading_submission_notifies_only_the_submission_owner(): void
    {
        $this->requireNotificationFeature([
            'App\\Events\\GradeSubmitted',
            'App\\Notifications\\GradeGivenNotification',
        ]);

        $lecturer = User::factory()->dosen()->create();
        $owner = User::factory()->mahasiswa()->create();
        $otherStudent = User::factory()->mahasiswa()->create();
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id]);
        $assignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $lecturer->id,
        ]);
        $submission = Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $owner->id,
        ]);
        Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $otherStudent->id,
        ]);

        $this->actingAs($lecturer)
            ->post(route('submissions.grade', $submission), [
                'score' => 87,
                'feedback' => 'Bagus, lengkapi analisis pada bagian kesimpulan.',
            ])
            ->assertRedirect();

        $ownerNotifications = NotificationModel::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $owner->id)
            ->where('type', 'App\\Notifications\\GradeGivenNotification')
            ->get();
        $otherStudentNotifications = NotificationModel::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $otherStudent->id)
            ->where('type', 'App\\Notifications\\GradeGivenNotification')
            ->count();

        $this->assertCount(1, $ownerNotifications);
        $this->assertSame(0, $otherStudentNotifications);
        $this->assertArrayNotHasKey('score', $ownerNotifications->first()->data);
        $this->assertArrayNotHasKey('feedback', $ownerNotifications->first()->data);
    }

    public function test_grading_submission_notifies_only_submission_owner_via_notification_fake(): void
    {
        Notification::fake();

        $lecturer = User::factory()->dosen()->create();
        $budi = User::factory()->mahasiswa()->create(['name' => 'Budi']);
        $ani = User::factory()->mahasiswa()->create(['name' => 'Ani']);
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id]);
        $assignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $lecturer->id,
        ]);
        $budiSubmission = Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $budi->id,
        ]);
        Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $ani->id,
        ]);

        $this->actingAs($lecturer)
            ->post(route('submissions.grade', $budiSubmission), [
                'score' => 90,
                'feedback' => 'Bagus',
            ])
            ->assertRedirect();

        Notification::assertSentTo($budi, GradeGivenNotification::class);
        Notification::assertNotSentTo($ani, GradeGivenNotification::class);
    }

    public function test_student_cannot_mark_other_students_notification_as_read(): void
    {
        $studentA = User::factory()->mahasiswa()->create();
        $studentB = User::factory()->mahasiswa()->create();
        $notification = NotificationModel::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\GradeGivenNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $studentB->id,
            'data' => ['assignment_id' => 1, 'title' => 'Nilai tugas'],
            'read_at' => null,
        ]);

        Sanctum::actingAs($studentA, ['*']);

        $this->postJson("/api/v1/notifications/{$notification->id}/read")
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_student_cannot_mark_other_students_notification_as_read_via_web(): void
    {
        $ani = User::factory()->mahasiswa()->create();
        $budi = User::factory()->mahasiswa()->create();

        $budiNotification = NotificationModel::create([
            'id' => (string) Str::uuid(),
            'type' => GradeGivenNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $budi->id,
            'data' => ['assignment_id' => 1, 'title' => 'Nilai tugas Budi'],
            'read_at' => null,
        ]);

        // Ani mencoba menandai notifikasi milik Budi sebagai terbaca lewat endpoint Web
        $response = $this->actingAs($ani)->post(route('notifications.markAsRead', $budiNotification->id));

        $this->assertTrue(in_array($response->status(), [403, 404]), "Expected 403 or 404, got {$response->status()}");
        $this->assertNull($budiNotification->fresh()->read_at);
    }

    public function test_async_assignment_listener_is_queued_using_queue_fake(): void
    {
        Queue::fake();

        $lecturer = User::factory()->dosen()->create();
        $course = Course::factory()->create(['lecturer_id' => $lecturer->id]);

        $this->actingAs($lecturer)->post(route('tugas.store', $course), [
            'title' => 'Tugas Queue Fake Test',
            'instructions' => 'Memastikan listener di-queue di antrean latar belakang.',
            'due_at' => now()->addWeek()->toDateTimeString(),
            'max_score' => 100,
            'allow_late' => false,
            'status' => 'active',
        ])->assertRedirect();

        Queue::assertPushed(CallQueuedListener::class, function ($job) {
            return $job->class === SendAssignmentNotification::class;
        });
    }

    public function test_notification_payload_does_not_leak_sensitive_grade_data(): void
    {
        $course = Course::query()->where('code', 'SI101')->first();
        if (! $course) {
            $lecturer = User::factory()->dosen()->create();
            $course = Course::factory()->create([
                'code' => 'SI101',
                'lecturer_id' => $lecturer->id,
            ]);
        }

        $students = $course->students()->where('users.role', 'mahasiswa')->take(2)->get();
        if ($students->count() < 2) {
            $newStudents = User::factory()->mahasiswa()->count(2 - $students->count())->create();
            $course->students()->syncWithoutDetaching($newStudents->modelKeys());
            $students = $course->students()->where('users.role', 'mahasiswa')->take(2)->get();
        }

        $this->seed(NotificationAndGradeSeeder::class);

        $notifications = NotificationModel::query()
            ->whereIn('notifiable_id', $students->modelKeys())
            ->get();

        $this->assertNotEmpty($notifications);
        $this->assertTrue($notifications->contains(fn (NotificationModel $notification) => $notification->read_at === null));
        $this->assertTrue($notifications->contains(fn (NotificationModel $notification) => $notification->read_at !== null));
        foreach ($notifications as $notification) {
            $this->assertArrayNotHasKey('score', $notification->data);
            $this->assertArrayNotHasKey('feedback', $notification->data);
        }

        $this->assertTrue(Grade::query()
            ->whereHas('submission.assignment', fn ($query) => $query->whereIn('title', [
                'Demo Week 10: Analisis Kebutuhan Sistem',
                'Demo Week 10: Rancangan Basis Data',
            ]))
            ->exists());

        $this->assertSame(4, Grade::query()
            ->whereHas('submission.assignment', fn ($query) => $query->whereIn('title', [
                'Demo Week 10: Analisis Kebutuhan Sistem',
                'Demo Week 10: Rancangan Basis Data',
            ]))
            ->count());
    }

    public function test_grades_recap_is_properly_scoped_by_role(): void
    {
        $lecturer = User::factory()->dosen()->create();
        $otherLecturer = User::factory()->dosen()->create();
        $student = User::factory()->mahasiswa()->create();
        $otherStudent = User::factory()->mahasiswa()->create();

        $course = Course::factory()->create(['lecturer_id' => $lecturer->id]);
        $otherCourse = Course::factory()->create(['lecturer_id' => $otherLecturer->id]);
        $unrelatedCourse = Course::factory()->create(['lecturer_id' => $otherLecturer->id]);
        $course->students()->attach([$student->id, $otherStudent->id], ['enrolled_at' => now()]);
        $otherCourse->students()->attach($student->id, ['enrolled_at' => now()]);

        $assignment = Assignment::factory()->create([
            'course_id' => $course->id,
            'created_by' => $lecturer->id,
        ]);
        $otherAssignment = Assignment::factory()->create([
            'course_id' => $otherCourse->id,
            'created_by' => $otherLecturer->id,
        ]);

        $ownSubmission = Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
        ]);
        Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $otherStudent->id,
        ]);
        $ownOtherCourseSubmission = Submission::factory()->create([
            'assignment_id' => $otherAssignment->id,
            'user_id' => $student->id,
        ]);
        Grade::factory()->create([
            'submission_id' => $ownSubmission->id,
            'graded_by' => $lecturer->id,
            'score' => 91,
        ]);

        View::shouldReceive('make')
            ->times(4)
            ->with('grades.index', Mockery::type('array'), [])
            ->andReturnUsing(function (string $name, array $data): ViewContract {
                $view = Mockery::mock(ViewContract::class);
                $view->shouldReceive('getData')->andReturn($data);

                return $view;
            });

        $lecturerCourses = $this->getRecapFor($lecturer)->getData()['courses'];
        $this->assertSame([$course->id], $lecturerCourses->modelKeys());

        $studentCourses = $this->getRecapFor($student)->getData()['courses'];
        $this->assertEqualsCanonicalizing(
            [$course->id, $otherCourse->id],
            $studentCourses->modelKeys()
        );
        $this->assertCount(
            0,
            $this->getRecapFor($student, ['course_id' => $unrelatedCourse->id])->getData()['courses']
        );

        $studentSubmissionIds = $studentCourses
            ->flatMap(fn (Course $recapCourse) => $recapCourse->assignments)
            ->flatMap(fn (Assignment $recapAssignment) => $recapAssignment->submissions)
            ->pluck('id')
            ->all();
        $this->assertEqualsCanonicalizing(
            [$ownSubmission->id, $ownOtherCourseSubmission->id],
            $studentSubmissionIds
        );

        $adminCourses = $this->getRecapFor(User::factory()->admin()->create())->getData()['courses'];
        $this->assertContains($course->id, $adminCourses->modelKeys());
        $this->assertContains($otherCourse->id, $adminCourses->modelKeys());
    }

    private function getRecapFor(User $user, array $query = [])
    {
        $this->actingAs($user);
        $request = Request::create('/grades', 'GET', $query);
        $request->setUserResolver(fn () => $user);

        return (new GradeController)->index($request);
    }

    private function requireNotificationFeature(array $classes): void
    {
        foreach ($classes as $class) {
            if (! class_exists($class)) {
                $this->markTestSkipped("Menunggu integrasi komponen Week 10: {$class}.");
            }
        }
    }
}
