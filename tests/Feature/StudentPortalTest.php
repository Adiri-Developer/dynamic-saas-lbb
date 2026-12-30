<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\LearningMaterial;
use App\Models\Plan;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentGrade;
use App\Models\Tenant;
use App\Models\Tutor;
use App\Models\User;
use App\Services\SubscriptionLimitService;
use App\Services\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentPortalTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $studentUser;

    private Student $student;

    private Classroom $classroom;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-portal-siswa']);
        app(TenantContext::class)->set($this->tenant);

        $this->studentUser = User::factory()->forTenant($this->tenant)->create();
        $this->student = Student::factory()->create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->studentUser->id,
            'name' => 'Aisyah Putri',
        ]);

        $tutor = Tutor::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->classroom = Classroom::factory()->create([
            'tenant_id' => $this->tenant->id,
            'tutor_id' => $tutor->id,
            'name' => 'Kelas Intensif A',
        ]);
        $this->classroom->students()->attach($this->student->id);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_student_portal_displays_own_attendance_grades_invoices_and_materials(): void
    {
        $this->withoutVite();

        $session = ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->classroom->tutor_id,
        ]);

        StudentAttendance::factory()->create([
            'tenant_id' => $this->tenant->id,
            'class_session_id' => $session->id,
            'student_id' => $this->student->id,
            'status' => StudentAttendance::STATUS_PRESENT,
        ]);

        StudentGrade::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $this->student->id,
            'classroom_id' => $this->classroom->id,
            'subject' => 'Matematika',
            'score' => 92,
            'max_score' => 100,
        ]);

        Invoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $this->student->id,
            'status' => Invoice::STATUS_UNPAID,
        ]);

        LearningMaterial::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'title' => 'Ringkasan Aljabar',
        ]);

        // Another student's grade must NOT appear
        $otherStudent = Student::factory()->create(['tenant_id' => $this->tenant->id]);
        StudentGrade::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $otherStudent->id,
            'classroom_id' => $this->classroom->id,
            'subject' => 'Rahasia Siswa Lain',
        ]);

        $this->actingAs($this->studentUser)
            ->get(route('portal.student.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Portal/Student/Dashboard')
                ->where('student.name', 'Aisyah Putri')
                ->has('classrooms', 1)
                ->has('attendances', 1)
                ->where('attendanceSummary.rate', 100)
                ->has('invoices', 1)
                ->has('grades', 1)
                ->where('grades.0.subject', 'Matematika')
                ->has('materials', 1)
            );
    }

    public function test_student_can_upload_proof_and_pay_only_own_invoice(): void
    {
        Storage::fake('local');

        $ownInvoice = Invoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $this->student->id,
            'status' => Invoice::STATUS_UNPAID,
        ]);

        $otherStudent = Student::factory()->create(['tenant_id' => $this->tenant->id]);
        $otherInvoice = Invoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $otherStudent->id,
            'status' => Invoice::STATUS_UNPAID,
        ]);

        // Cannot upload proof for another student's invoice
        $this->actingAs($this->studentUser)
            ->post(route('portal.student.invoices.proof', $otherInvoice->id), [
                'proof' => UploadedFile::fake()->image('bukti.jpg'),
            ])->assertNotFound();

        // Can upload proof for own invoice
        $this->actingAs($this->studentUser)
            ->post(route('portal.student.invoices.proof', $ownInvoice->id), [
                'proof' => UploadedFile::fake()->image('bukti.jpg'),
                'payment_method' => 'transfer',
            ])->assertRedirect();

        $ownInvoice->refresh();
        $this->assertSame(Invoice::STATUS_PENDING_VERIFICATION, $ownInvoice->status);
        Storage::disk('local')->assertExists($ownInvoice->payment_proof_path);

        // Online payment requires plan feature
        $this->actingAs($this->studentUser)
            ->post(route('portal.student.invoices.pay', $ownInvoice->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $basic = Plan::where('slug', 'basic')->firstOrFail();
        app(SubscriptionLimitService::class)->assignPlan($this->tenant, $basic);

        $this->actingAs($this->studentUser)
            ->post(route('portal.student.invoices.pay', $ownInvoice->id))
            ->assertRedirect();

        $this->assertDatabaseHas('payments', [
            'tenant_id' => $this->tenant->id,
            'payable_type' => Invoice::class,
            'payable_id' => $ownInvoice->id,
        ]);
    }

    public function test_learning_material_download_enforces_tenant_and_enrollment_isolation(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('materials/modul-a.pdf', 'pdf-content');

        $enrolledMaterial = LearningMaterial::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'file_path' => 'materials/modul-a.pdf',
            'original_filename' => 'modul-a.pdf',
        ]);

        $otherClassroom = Classroom::factory()->create(['tenant_id' => $this->tenant->id]);
        $otherMaterial = LearningMaterial::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $otherClassroom->id,
            'file_path' => 'materials/modul-a.pdf',
            'original_filename' => 'modul-rahasia.pdf',
        ]);

        // Enrolled student can download
        $this->actingAs($this->studentUser)
            ->get(route('portal.materials.download', $enrolledMaterial->id))
            ->assertOk();

        // Student not enrolled in otherClassroom gets 403
        $this->actingAs($this->studentUser)
            ->get(route('portal.materials.download', $otherMaterial->id))
            ->assertForbidden();

        // User from Tenant B gets 404
        $tenantB = Tenant::factory()->create(['slug' => 'lbb-portal-b']);
        $userB = User::factory()->forTenant($tenantB)->create();
        app(TenantContext::class)->set($tenantB);

        $this->actingAs($userB)
            ->get(route('portal.materials.download', $enrolledMaterial->id))
            ->assertNotFound();
    }
}
