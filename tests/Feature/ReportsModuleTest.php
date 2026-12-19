<?php

namespace Tests\Feature;

use App\Filament\App\Widgets\OperationalStatsOverview;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Tenant;
use App\Models\Tutor;
use App\Models\TutorPayroll;
use App\Models\User;
use App\Services\ReportService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportsModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-laporan']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();
        app(TenantContext::class)->set($this->tenant);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_unauthenticated_user_cannot_access_reports_page(): void
    {
        $this->get('/app/reports')->assertRedirect('/app/login');
    }

    public function test_admin_can_access_reports_page_and_dashboard_with_stats(): void
    {
        Student::factory()->count(2)->create(['tenant_id' => $this->tenant->id, 'status' => 'active']);

        $this->actingAs($this->admin)->get('/app')->assertOk();
        $this->actingAs($this->admin)->get('/app/reports')->assertOk()->assertSee('Laporan Operasional');

        Livewire::actingAs($this->admin)
            ->test(OperationalStatsOverview::class)
            ->assertSee('Siswa Aktif')
            ->assertSee('2');
    }

    public function test_report_service_calculates_students_revenue_attendance_and_payroll(): void
    {
        $program = Program::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Matematika Intensif']);
        $tutor = Tutor::factory()->create(['tenant_id' => $this->tenant->id, 'rate_per_session' => 100000]);
        $classroom = Classroom::factory()->create([
            'tenant_id' => $this->tenant->id,
            'program_id' => $program->id,
            'tutor_id' => $tutor->id,
        ]);

        $activeA = Student::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => 'active',
            'created_at' => '2026-12-03 10:00:00',
        ]);
        $activeB = Student::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => 'active',
            'created_at' => '2026-10-15 10:00:00',
        ]);
        Student::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => 'inactive',
            'created_at' => '2026-10-15 10:00:00',
        ]);

        $classroom->students()->attach([$activeA->id, $activeB->id]);

        // Invoices for Dec 2026 + 1 paid in Nov 2026 for trend
        Invoice::factory()->paid()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $activeA->id,
            'period_month' => 12,
            'period_year' => 2026,
            'amount' => 500000,
        ]);
        Invoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $activeB->id,
            'period_month' => 12,
            'period_year' => 2026,
            'amount' => 300000,
            'status' => Invoice::STATUS_PENDING_VERIFICATION,
        ]);
        Invoice::factory()->paid()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $activeA->id,
            'period_month' => 11,
            'period_year' => 2026,
            'amount' => 400000,
        ]);

        // Sessions: 1 completed (present tutor), 1 completed (absent tutor), 1 cancelled
        $session1 = ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $classroom->id,
            'tutor_id' => $tutor->id,
            'session_date' => '2026-12-05',
            'status' => ClassSession::STATUS_COMPLETED,
            'tutor_status' => ClassSession::TUTOR_STATUS_PRESENT,
        ]);
        $session2 = ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $classroom->id,
            'tutor_id' => $tutor->id,
            'session_date' => '2026-12-10',
            'status' => ClassSession::STATUS_COMPLETED,
            'tutor_status' => ClassSession::TUTOR_STATUS_ABSENT,
        ]);
        $cancelled = ClassSession::factory()->cancelled()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $classroom->id,
            'tutor_id' => $tutor->id,
            'session_date' => '2026-12-12',
            'tutor_status' => ClassSession::TUTOR_STATUS_PRESENT,
        ]);

        // Student attendances: 3 present, 1 absent on non-cancelled sessions; 1 on cancelled (excluded)
        StudentAttendance::factory()->create([
            'tenant_id' => $this->tenant->id,
            'class_session_id' => $session1->id,
            'student_id' => $activeA->id,
            'status' => StudentAttendance::STATUS_PRESENT,
        ]);
        StudentAttendance::factory()->create([
            'tenant_id' => $this->tenant->id,
            'class_session_id' => $session1->id,
            'student_id' => $activeB->id,
            'status' => StudentAttendance::STATUS_PRESENT,
        ]);
        StudentAttendance::factory()->create([
            'tenant_id' => $this->tenant->id,
            'class_session_id' => $session2->id,
            'student_id' => $activeA->id,
            'status' => StudentAttendance::STATUS_PRESENT,
        ]);
        StudentAttendance::factory()->create([
            'tenant_id' => $this->tenant->id,
            'class_session_id' => $session2->id,
            'student_id' => $activeB->id,
            'status' => StudentAttendance::STATUS_ABSENT,
        ]);
        StudentAttendance::factory()->create([
            'tenant_id' => $this->tenant->id,
            'class_session_id' => $cancelled->id,
            'student_id' => $activeA->id,
            'status' => StudentAttendance::STATUS_ABSENT,
        ]);

        // Tutor payroll: 1 paid (100k), 1 draft (50k)
        TutorPayroll::factory()->paid()->create([
            'tenant_id' => $this->tenant->id,
            'tutor_id' => $tutor->id,
            'period_month' => 12,
            'period_year' => 2026,
            'total_sessions' => 1,
            'rate_per_session' => 100000,
            'base_amount' => 100000,
        ]);

        $summary = app(ReportService::class)->getOperationalSummary($this->tenant, 12, 2026);

        $this->assertSame(2, $summary['students']['active']);
        $this->assertSame(1, $summary['students']['inactive']);
        $this->assertSame(3, $summary['students']['total']);
        $this->assertSame(1, $summary['students']['new_this_month']);
        $this->assertSame('Matematika Intensif', $summary['students']['by_program'][0]['program_name']);
        $this->assertSame(2, $summary['students']['by_program'][0]['students_count']);

        $this->assertEquals(500000, $summary['revenue']['paid']);
        $this->assertEquals(300000, $summary['revenue']['outstanding']);
        $this->assertEquals(300000, $summary['revenue']['pending_verification']);
        $this->assertEquals(62.5, $summary['revenue']['collection_rate']);
        $this->assertCount(6, $summary['revenue']['trend']);
        $this->assertEquals(400000, $summary['revenue']['trend'][4]['amount']);
        $this->assertEquals(500000, $summary['revenue']['trend'][5]['amount']);

        $this->assertSame(3, $summary['attendance']['sessions_total']);
        $this->assertSame(2, $summary['attendance']['sessions_completed']);
        $this->assertSame(1, $summary['attendance']['sessions_cancelled']);
        $this->assertSame(3, $summary['attendance']['student_present']);
        $this->assertSame(1, $summary['attendance']['student_absent']);
        $this->assertEquals(75.0, $summary['attendance']['student_rate']);
        $this->assertEquals(50.0, $summary['attendance']['tutor_rate']);

        $this->assertEquals(100000, $summary['payroll']['paid']);
        $this->assertEquals(400000, $summary['payroll']['net_cashflow']);
    }

    public function test_reports_are_strictly_isolated_between_tenants(): void
    {
        $tenantB = Tenant::factory()->create(['slug' => 'lbb-laporan-b']);
        $context = app(TenantContext::class);

        $context->clear();
        $studentB = Student::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Siswa Tenant B',
            'status' => 'active',
        ]);
        Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'student_id' => $studentB->id,
            'invoice_number' => 'INV-202612-0001',
            'period_month' => 12,
            'period_year' => 2026,
            'amount' => 999000,
            'due_date' => '2026-12-10',
            'status' => Invoice::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $context->set($this->tenant);
        $summaryA = app(ReportService::class)->getOperationalSummary($this->tenant, 12, 2026);

        $this->assertSame(0, $summaryA['students']['active']);
        $this->assertEquals(0, $summaryA['revenue']['paid']);
    }

    public function test_export_summary_csv_contains_bom_and_neutralizes_formulas(): void
    {
        Program::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => '=SUM(A1:A2)',
        ]);

        $csv = app(ReportService::class)->exportSummaryCsv($this->tenant, 12, 2026);

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Desember 2026', $csv);
        $this->assertStringContainsString("'=SUM(A1:A2)", $csv);
    }
}
