<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Services\PaymentGatewayService;
use App\Services\SubscriptionLimitService;
use App\Services\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentGatewayModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
        config()->set('services.payment_gateway.driver', Payment::PROVIDER_MOCK);
        config()->set('services.midtrans.server_key', 'test-midtrans-server-key');
        config()->set('services.xendit.webhook_token', 'test-xendit-webhook-token');

        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-pay']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();
        app(TenantContext::class)->set($this->tenant);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_subscription_page_renders_upgrade_actions_for_paid_plans(): void
    {
        $this->actingAs($this->admin)
            ->get('/app/subscription')
            ->assertOk()
            ->assertSee('Upgrade ke Basic')
            ->assertSee('Upgrade ke Pro');
    }

    public function test_midtrans_webhook_activates_subscription_and_is_idempotent(): void
    {
        $basic = Plan::where('slug', 'basic')->firstOrFail();
        $pro = Plan::where('slug', 'pro')->firstOrFail();

        // Tenant starts on Basic
        $existingSub = app(SubscriptionLimitService::class)->assignPlan($this->tenant, $basic);

        $payment = app(PaymentGatewayService::class)->createSubscriptionCheckout(
            tenant: $this->tenant,
            plan: $pro,
            payerEmail: $this->admin->email,
        );

        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertDatabaseHas('tenant_subscriptions', [
            'id' => $payment->payable_id,
            'tenant_id' => $this->tenant->id,
            'plan_id' => $pro->id,
            'status' => TenantSubscription::STATUS_PENDING,
        ]);

        // Invalid signature must be rejected
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $payment->external_order_id,
            'status_code' => '200',
            'gross_amount' => (string) (int) round((float) $payment->amount),
            'signature_key' => 'invalid-signature',
            'transaction_status' => 'settlement',
        ])->assertForbidden();

        $this->assertSame(Payment::STATUS_PENDING, $payment->fresh()->status);

        // Valid signature activates Pro and cancels Basic
        $grossAmount = (string) (int) round((float) $payment->amount);
        $signature = hash('sha512', $payment->external_order_id.'200'.$grossAmount.'test-midtrans-server-key');

        $payload = [
            'order_id' => $payment->external_order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'MID-TX-001',
        ];

        $this->postJson(route('webhooks.midtrans'), $payload)
            ->assertOk()
            ->assertJson(['status' => Payment::STATUS_PAID]);

        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
        $this->assertSame(TenantSubscription::STATUS_CANCELLED, $existingSub->fresh()->status);
        $this->assertSame('pro', $this->tenant->fresh()->currentPlan()?->slug);

        // Duplicate webhook with failure status must not downgrade a paid payment
        $this->postJson(route('webhooks.midtrans'), [
            ...$payload,
            'transaction_status' => 'cancel',
        ])->assertOk()->assertJson(['status' => Payment::STATUS_PAID]);

        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
    }

    public function test_xendit_webhook_settles_spp_invoice_online(): void
    {
        $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
        $invoice = Invoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $student->id,
            'amount' => 350000,
            'status' => Invoice::STATUS_UNPAID,
        ]);

        $payment = app(PaymentGatewayService::class)->createInvoiceCheckout(
            invoice: $invoice,
            payerEmail: 'ortu@example.com',
        );

        // Invalid token rejected
        $this->withHeader('x-callback-token', 'wrong-token')
            ->postJson(route('webhooks.xendit'), [
                'external_id' => $payment->external_order_id,
                'status' => 'PAID',
            ])->assertForbidden();

        // Valid token settles payment and invoice
        $this->withHeader('x-callback-token', 'test-xendit-webhook-token')
            ->postJson(route('webhooks.xendit'), [
                'id' => 'XEN-INV-001',
                'external_id' => $payment->external_order_id,
                'status' => 'PAID',
            ])->assertOk()
            ->assertJson(['status' => Payment::STATUS_PAID]);

        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertNotNull($invoice->fresh()->paid_at);
    }

    public function test_mock_checkout_page_enforces_tenant_isolation_and_settles_payment(): void
    {
        $pro = Plan::where('slug', 'pro')->firstOrFail();
        $payment = app(PaymentGatewayService::class)->createSubscriptionCheckout($this->tenant, $pro);

        $tenantB = Tenant::factory()->create(['slug' => 'lbb-pay-b']);
        $adminB = User::factory()->forTenant($tenantB)->create();

        // Tenant B cannot view or complete Tenant A's payment
        $this->actingAs($adminB)
            ->get(route('payments.mock.show', $payment->external_order_id))
            ->assertNotFound();

        $this->actingAs($adminB)
            ->post(route('payments.mock.complete', $payment->external_order_id), ['action' => 'pay'])
            ->assertNotFound();

        // Tenant A can view and settle
        $this->actingAs($this->admin)
            ->get(route('payments.mock.show', $payment->external_order_id))
            ->assertOk();

        $this->actingAs($this->admin)
            ->post(route('payments.mock.complete', $payment->external_order_id), ['action' => 'pay'])
            ->assertRedirect(url('/app/subscription'));

        $this->assertSame(Payment::STATUS_PAID, $payment->fresh()->status);
        $this->assertSame('pro', $this->tenant->fresh()->currentPlan()?->slug);
    }

    public function test_payments_are_isolated_between_tenants(): void
    {
        $tenantB = Tenant::factory()->create(['slug' => 'lbb-pay-iso-b']);
        $context = app(TenantContext::class);

        $context->clear();
        $paymentB = Payment::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'payable_type' => Tenant::class,
            'payable_id' => $tenantB->id,
            'provider' => Payment::PROVIDER_MOCK,
            'external_order_id' => 'SUB-ISO-B-0001',
            'amount' => 149000,
            'status' => Payment::STATUS_PENDING,
        ]);

        $context->set($this->tenant);
        $this->assertFalse(Payment::all()->contains('id', $paymentB->id));
    }
}
