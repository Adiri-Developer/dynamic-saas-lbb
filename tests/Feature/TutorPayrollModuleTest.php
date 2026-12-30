<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\Program;
use App\Models\Tenant;
use App\Models\Tutor;
use App\Models\TutorPayroll;
use App\Models\User;
use App\Services\TenantContext;
use App\Services\TutorPayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TutorPayrollModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    private Classroom $classroom;

    private Tutor $tutor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-payroll']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();
        app(TenantContext::class)->set($this->tenant);

        $program = Program::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->tutor = Tutor::factory()->create([
            'tenant_id' => $this->tenant->id,
            'rate_per_session' => 75000,
        ]);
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

    public function test_unauthenticated_user_cannot_access_tutor_payrolls_page(): void
    {
        $this->get('/app/tutor-payrolls')->assertRedirect('/app/login');
    }

    public function test_admin_can_access_tutor_payroll_pages(): void
    {
        $payroll = TutorPayroll::factory()->create([
            'tenant_id' => $this->tenant->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $this->actingAs($this->admin)->get('/app/tutor-payrolls')->assertOk();
        $this->actingAs($this->admin)->get('/app/tutor-payrolls/create')->assertOk();
        $this->actingAs($this->admin)->get("/app/tutor-payrolls/{$payroll->id}/edit")->assertOk();
    }

    public function test_class_session_snapshots_tutor_rate_when_payable(): void
    {
        $session = ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
            'tutor_status' => ClassSession::TUTOR_STATUS_PRESENT,
            'status' => ClassSession::STATUS_COMPLETED,
            'tutor_fee_snapshot' => null,
        ]);

        $this->assertEquals(75000, (float) $session->fresh()->tutor_fee_snapshot);

        // Changing tutor rate later does not retroactively change snapshot
        $this->tutor->update(['rate_per_session' => 100000]);
        $this->assertEquals(75000, (float) $session->fresh()->tutor_fee_snapshot);
    }

    public function test_generate_monthly_payrolls_counts_only_payable_sessions_and_respects_paid_status(): void
    {
        // Two payable sessions in Dec 2026 (one using old snapshot 75k, one substitute)
        ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
            'session_date' => '2026-12-05',
            'tutor_status' => ClassSession::TUTOR_STATUS_PRESENT,
            'status' => ClassSession::STATUS_COMPLETED,
            'tutor_fee_snapshot' => 75000,
        ]);
        ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
            'session_date' => '2026-12-12',
            'tutor_status' => ClassSession::TUTOR_STATUS_SUBSTITUTE,
            'status' => ClassSession::STATUS_COMPLETED,
            'tutor_fee_snapshot' => 80000,
        ]);
        // Non-payable: absent, cancelled, and different month
        ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
            'session_date' => '2026-12-15',
            'tutor_status' => ClassSession::TUTOR_STATUS_ABSENT,
            'status' => ClassSession::STATUS_COMPLETED,
        ]);
        ClassSession::factory()->cancelled()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
            'session_date' => '2026-12-18',
            'tutor_status' => ClassSession::TUTOR_STATUS_PRESENT,
        ]);
        ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
            'session_date' => '2026-11-20',
            'tutor_status' => ClassSession::TUTOR_STATUS_PRESENT,
            'status' => ClassSession::STATUS_COMPLETED,
        ]);

        $service = app(TutorPayrollService::class);
        $processed = $service->generateMonthlyPayrolls($this->tenant, 12, 2026);

        $this->assertSame(1, $processed);

        $payroll = TutorPayroll::where('tutor_id', $this->tutor->id)
            ->where('period_month', 12)
            ->where('period_year', 2026)
            ->firstOrFail();

        $this->assertSame(2, $payroll->total_sessions);
        $this->assertEquals(155000, (float) $payroll->base_amount);
        $this->assertEquals(155000, (float) $payroll->total_amount);

        // Apply bonus & deduction
        $payroll->update(['bonus' => 25000, 'deduction' => 10000]);
        $this->assertEquals(170000, (float) $payroll->fresh()->total_amount);

        // Mark as paid; subsequent recalculation must not touch it
        $payroll->approve();
        $this->assertSame(TutorPayroll::STATUS_APPROVED, $payroll->fresh()->status);
        $payroll->markAsPaid();
        $this->assertSame(TutorPayroll::STATUS_PAID, $payroll->fresh()->status);
        $this->assertNotNull($payroll->fresh()->paid_at);

        ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
            'session_date' => '2026-12-20',
            'tutor_status' => ClassSession::TUTOR_STATUS_PRESENT,
            'status' => ClassSession::STATUS_COMPLETED,
        ]);

        $this->assertSame(0, $service->generateMonthlyPayrolls($this->tenant, 12, 2026));
        $this->assertSame(2, $payroll->fresh()->total_sessions);
    }

    public function test_tutor_payrolls_are_isolated_between_tenants(): void
    {
        $context = app(TenantContext::class);
        $tenantB = Tenant::factory()->create(['slug' => 'lbb-payroll-b']);

        $context->clear();
        $tutorB = Tutor::withoutGlobalScopes()->create(['tenant_id' => $tenantB->id, 'name' => 'Tutor B']);
        $payrollB = TutorPayroll::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'tutor_id' => $tutorB->id,
            'period_month' => 12,
            'period_year' => 2026,
            'total_sessions' => 5,
            'rate_per_session' => 50000,
            'base_amount' => 250000,
            'status' => TutorPayroll::STATUS_DRAFT,
        ]);

        $context->set($this->tenant);
        $this->assertFalse(TutorPayroll::all()->contains('id', $payrollB->id));
    }
}
