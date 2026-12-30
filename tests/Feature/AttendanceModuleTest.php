<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Tenant;
use App\Models\Tutor;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    private Classroom $classroom;

    private Tutor $tutor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-absensi']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();

        app(TenantContext::class)->set($this->tenant);

        $program = Program::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->tutor = Tutor::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->classroom = Classroom::factory()->create([
            'tenant_id' => $this->tenant->id,
            'program_id' => $program->id,
            'tutor_id' => $this->tutor->id,
        ]);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_unauthenticated_user_cannot_access_class_sessions_page(): void
    {
        $this->get('/app/class-sessions')->assertRedirect('/app/login');
    }

    public function test_admin_can_access_class_session_pages(): void
    {
        $session = ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $this->actingAs($this->admin)->get('/app/class-sessions')->assertOk();
        $this->actingAs($this->admin)->get('/app/class-sessions/create')->assertOk();
        $this->actingAs($this->admin)->get("/app/class-sessions/{$session->id}/edit")->assertOk();
    }

    public function test_sync_student_attendances_adds_only_active_enrolled_students_and_is_idempotent(): void
    {
        $activeStudentA = Student::factory()->create(['tenant_id' => $this->tenant->id, 'status' => 'active']);
        $activeStudentB = Student::factory()->create(['tenant_id' => $this->tenant->id, 'status' => 'active']);
        $inactiveStudent = Student::factory()->create(['tenant_id' => $this->tenant->id, 'status' => 'inactive']);

        $this->classroom->students()->attach([
            $activeStudentA->id,
            $activeStudentB->id,
            $inactiveStudent->id,
        ]);

        $session = ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $added = $session->syncStudentAttendances();
        $this->assertSame(2, $added);
        $this->assertDatabaseHas('student_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $activeStudentA->id,
            'status' => StudentAttendance::STATUS_PRESENT,
        ]);
        $this->assertDatabaseMissing('student_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $inactiveStudent->id,
        ]);

        // Update one student to sick, then re-sync should preserve it
        StudentAttendance::where('class_session_id', $session->id)
            ->where('student_id', $activeStudentA->id)
            ->update(['status' => StudentAttendance::STATUS_SICK]);

        $addedAgain = $session->syncStudentAttendances();
        $this->assertSame(0, $addedAgain);
        $this->assertDatabaseHas('student_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $activeStudentA->id,
            'status' => StudentAttendance::STATUS_SICK,
        ]);
    }

    public function test_payable_for_tutor_checks_session_and_tutor_status(): void
    {
        $present = ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
            'tutor_status' => ClassSession::TUTOR_STATUS_PRESENT,
            'status' => ClassSession::STATUS_COMPLETED,
        ]);
        $substitute = ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
            'tutor_status' => ClassSession::TUTOR_STATUS_SUBSTITUTE,
            'status' => ClassSession::STATUS_COMPLETED,
        ]);
        $absent = ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
            'tutor_status' => ClassSession::TUTOR_STATUS_ABSENT,
            'status' => ClassSession::STATUS_COMPLETED,
        ]);
        $cancelled = ClassSession::factory()->cancelled()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
            'tutor_status' => ClassSession::TUTOR_STATUS_PRESENT,
        ]);

        $this->assertTrue($present->isPayableForTutor());
        $this->assertTrue($substitute->isPayableForTutor());
        $this->assertFalse($absent->isPayableForTutor());
        $this->assertFalse($cancelled->isPayableForTutor());
    }

    public function test_sessions_and_attendances_are_isolated_between_tenants(): void
    {
        $context = app(TenantContext::class);
        $tenantB = Tenant::factory()->create(['slug' => 'lbb-absensi-b']);

        $context->clear();
        $programB = Program::withoutGlobalScopes()->create(['tenant_id' => $tenantB->id, 'name' => 'Program B']);
        $classroomB = Classroom::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'program_id' => $programB->id,
            'name' => 'Kelas B',
        ]);
        $studentB = Student::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Siswa B',
            'status' => 'active',
        ]);
        $sessionB = ClassSession::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'classroom_id' => $classroomB->id,
            'session_date' => now()->toDateString(),
            'tutor_status' => ClassSession::TUTOR_STATUS_PRESENT,
            'status' => ClassSession::STATUS_COMPLETED,
        ]);
        $attendanceB = StudentAttendance::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'class_session_id' => $sessionB->id,
            'student_id' => $studentB->id,
            'status' => StudentAttendance::STATUS_PRESENT,
        ]);

        $context->set($this->tenant);

        $this->assertFalse(ClassSession::all()->contains('id', $sessionB->id));
        $this->assertFalse(StudentAttendance::all()->contains('id', $attendanceB->id));
    }
}
