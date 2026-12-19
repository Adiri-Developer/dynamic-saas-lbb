<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Invoice;
use App\Models\Program;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BillingService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BillingModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-billing']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();
        app(TenantContext::class)->set($this->tenant);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_unauthenticated_user_cannot_access_invoices_page(): void
    {
        $this->get('/app/invoices')->assertRedirect('/app/login');
    }

    public function test_admin_can_access_invoice_pages(): void
    {
        $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
        $invoice = Invoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $student->id,
        ]);

        $this->actingAs($this->admin)->get('/app/invoices')->assertOk();
        $this->actingAs($this->admin)->get('/app/invoices/create')->assertOk();
        $this->actingAs($this->admin)->get("/app/invoices/{$invoice->id}/edit")->assertOk();
    }

    public function test_generate_monthly_invoices_uses_program_price_and_is_idempotent(): void
    {
        $program = Program::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price' => 450000,
        ]);
        $classroom = Classroom::factory()->create([
            'tenant_id' => $this->tenant->id,
            'program_id' => $program->id,
            'is_active' => true,
        ]);

        $enrolledStudent = Student::factory()->create(['tenant_id' => $this->tenant->id, 'status' => 'active']);
        $classroom->students()->attach($enrolledStudent->id);

        $defaultStudent = Student::factory()->create(['tenant_id' => $this->tenant->id, 'status' => 'active']);
        $inactiveStudent = Student::factory()->create(['tenant_id' => $this->tenant->id, 'status' => 'inactive']);

        $service = app(BillingService::class);
        $created = $service->generateMonthlyInvoices($this->tenant, 12, 2026, 300000);

        $this->assertSame(2, $created);
        $this->assertDatabaseHas('invoices', [
            'tenant_id' => $this->tenant->id,
            'student_id' => $enrolledStudent->id,
            'program_id' => $program->id,
            'amount' => 450000,
            'period_month' => 12,
            'period_year' => 2026,
            'status' => Invoice::STATUS_UNPAID,
        ]);
        $this->assertDatabaseHas('invoices', [
            'tenant_id' => $this->tenant->id,
            'student_id' => $defaultStudent->id,
            'amount' => 300000,
        ]);
        $this->assertDatabaseMissing('invoices', [
            'student_id' => $inactiveStudent->id,
        ]);

        // Re-running should not duplicate
        $this->assertSame(0, $service->generateMonthlyInvoices($this->tenant, 12, 2026, 300000));
    }

    public function test_submit_proof_and_mark_as_paid_transitions_status(): void
    {
        $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
        $invoice = Invoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $student->id,
            'status' => Invoice::STATUS_UNPAID,
        ]);

        $invoice->submitPaymentProof('payment-proofs/bukti-123.jpg', 'transfer');
        $invoice->refresh();

        $this->assertSame(Invoice::STATUS_PENDING_VERIFICATION, $invoice->status);
        $this->assertSame('payment-proofs/bukti-123.jpg', $invoice->payment_proof_path);

        $invoice->markAsPaid('qris');
        $invoice->refresh();

        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
        $this->assertSame('qris', $invoice->payment_method);
        $this->assertNotNull($invoice->paid_at);
    }

    public function test_payment_proof_endpoint_enforces_tenant_isolation(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('payment-proofs/tenant-a-proof.txt', 'dummy-proof');

        $studentA = Student::factory()->create(['tenant_id' => $this->tenant->id]);
        $invoiceA = Invoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $studentA->id,
            'payment_proof_path' => 'payment-proofs/tenant-a-proof.txt',
        ]);

        $response = $this->actingAs($this->admin)->get(route('invoices.proof', ['invoice' => $invoiceA->id]));
        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        // Another tenant's admin cannot view Tenant A's payment proof
        $tenantB = Tenant::factory()->create(['slug' => 'lbb-billing-b']);
        $adminB = User::factory()->forTenant($tenantB)->create();

        app(TenantContext::class)->set($tenantB);
        $this->actingAs($adminB)
            ->get(route('invoices.proof', ['invoice' => $invoiceA->id]))
            ->assertNotFound();
    }

    public function test_invoices_are_isolated_between_tenants(): void
    {
        $context = app(TenantContext::class);
        $tenantB = Tenant::factory()->create(['slug' => 'lbb-billing-iso-b']);

        $context->clear();
        $studentB = Student::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Siswa B',
            'status' => 'active',
        ]);
        $invoiceB = Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'student_id' => $studentB->id,
            'invoice_number' => 'INV-202612-0001',
            'period_month' => 12,
            'period_year' => 2026,
            'amount' => 500000,
            'due_date' => '2026-12-10',
            'status' => Invoice::STATUS_UNPAID,
        ]);

        $context->set($this->tenant);
        $this->assertFalse(Invoice::all()->contains('id', $invoiceB->id));
    }
}
