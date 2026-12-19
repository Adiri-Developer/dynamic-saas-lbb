<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\LearningMaterial;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentGrade;
use App\Models\Tenant;
use App\Models\Tutor;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TutorPortalTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $tutorUser;

    private Tutor $tutor;

    private Classroom $classroom;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-portal-tutor']);
        app(TenantContext::class)->set($this->tenant);

        $this->tutorUser = User::factory()->forTenant($this->tenant)->create();
        $this->tutor = Tutor::factory()->create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->tutorUser->id,
            'name' => 'Pak Hendra',
        ]);

        $this->classroom = Classroom::factory()->create([
            'tenant_id' => $this->tenant->id,
            'tutor_id' => $this->tutor->id,
            'name' => 'Kelas Fisika A',
        ]);

        $this->student = Student::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => 'active',
        ]);
        $this->classroom->students()->attach($this->student->id);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_tutor_portal_displays_assigned_classroom_and_records_attendance_grades_and_materials(): void
    {
        $this->withoutVite();
        Storage::fake('local');

        $this->actingAs($this->tutorUser)
            ->get(route('portal.tutor.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Portal/Tutor/Dashboard')
                ->where('tutor.name', 'Pak Hendra')
                ->has('classrooms', 1)
            );

        // Create session and save attendance
        $this->actingAs($this->tutorUser)
            ->post(route('portal.tutor.sessions.store'), [
                'classroom_id' => $this->classroom->id,
                'session_date' => '2026-12-19',
                'start_time' => '15:00',
                'end_time' => '16:30',
                'topic' => 'Hukum Newton',
            ])->assertRedirect();

        $session = ClassSession::where('classroom_id', $this->classroom->id)->firstOrFail();

        $this->actingAs($this->tutorUser)
            ->post(route('portal.tutor.sessions.attendance', $session->id), [
                'tutor_status' => ClassSession::TUTOR_STATUS_PRESENT,
                'topic' => 'Hukum Newton II',
                'attendances' => [
                    [
                        'student_id' => $this->student->id,
                        'status' => StudentAttendance::STATUS_SICK,
                        'notes' => 'Surat dokter',
                    ],
                ],
            ])->assertRedirect();

        $this->assertDatabaseHas('student_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $this->student->id,
            'status' => StudentAttendance::STATUS_SICK,
            'notes' => 'Surat dokter',
        ]);

        // Store grade
        $this->actingAs($this->tutorUser)
            ->post(route('portal.tutor.grades.store'), [
                'classroom_id' => $this->classroom->id,
                'student_id' => $this->student->id,
                'subject' => 'Fisika',
                'assessment_title' => 'Kuis Dinamika',
                'assessment_type' => StudentGrade::TYPE_QUIZ,
                'score' => 88,
                'max_score' => 100,
            ])->assertRedirect();

        $this->assertDatabaseHas('student_grades', [
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'student_id' => $this->student->id,
            'score' => 88,
        ]);

        // Upload material
        $this->actingAs($this->tutorUser)
            ->post(route('portal.tutor.materials.store'), [
                'classroom_id' => $this->classroom->id,
                'title' => 'Modul Hukum Newton',
                'description' => 'Latihan soal bab 2',
                'file' => UploadedFile::fake()->create('newton.pdf', 100, 'application/pdf'),
            ])->assertRedirect();

        $material = LearningMaterial::where('title', 'Modul Hukum Newton')->firstOrFail();
        Storage::disk('local')->assertExists($material->file_path);

        // Delete material removes file
        $this->actingAs($this->tutorUser)
            ->delete(route('portal.tutor.materials.destroy', $material->id))
            ->assertRedirect();

        Storage::disk('local')->assertMissing($material->file_path);
        $this->assertDatabaseMissing('learning_materials', ['id' => $material->id]);
    }

    public function test_tutor_cannot_manage_another_tutors_or_tenants_classroom(): void
    {
        $otherTutor = Tutor::factory()->create(['tenant_id' => $this->tenant->id]);
        $otherClassroom = Classroom::factory()->create([
            'tenant_id' => $this->tenant->id,
            'tutor_id' => $otherTutor->id,
        ]);
        $otherStudent = Student::factory()->create(['tenant_id' => $this->tenant->id]);
        $otherClassroom->students()->attach($otherStudent->id);

        $this->actingAs($this->tutorUser)
            ->post(route('portal.tutor.sessions.store'), [
                'classroom_id' => $otherClassroom->id,
                'session_date' => '2026-12-19',
            ])->assertNotFound();

        $this->actingAs($this->tutorUser)
            ->post(route('portal.tutor.grades.store'), [
                'classroom_id' => $otherClassroom->id,
                'student_id' => $otherStudent->id,
                'subject' => 'Kimia',
                'assessment_title' => 'Curang',
                'assessment_type' => StudentGrade::TYPE_EXAM,
                'score' => 100,
                'max_score' => 100,
            ])->assertNotFound();

        $this->actingAs($this->tutorUser)
            ->post(route('portal.tutor.materials.store'), [
                'classroom_id' => $otherClassroom->id,
                'title' => 'Ilegal',
                'external_url' => 'https://example.com/materi',
            ])->assertNotFound();
    }
}
