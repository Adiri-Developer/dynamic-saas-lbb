<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\Tutor;
use App\Models\User;
use App\Services\StudentImportService;
use App\Services\SubscriptionLimitService;
use App\Services\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionPlansModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-plans']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();
        $this->superAdmin = User::factory()->create(['is_super_admin' => true, 'tenant_id' => null]);
        app(TenantContext::class)->set($this->tenant);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_plan_seeder_creates_free_basic_and_pro_plans(): void
    {
        $this->assertDatabaseHas('plans', ['slug' => 'free', 'max_students' => 25]);
        $this->assertDatabaseHas('plans', ['slug' => 'basic', 'max_students' => 150]);
        $this->assertDatabaseHas('plans', ['slug' => 'pro', 'max_students' => null]);
    }

    public function test_tenant_admin_and_super_admin_can_access_plan_pages(): void
    {
        $this->actingAs($this->admin)
            ->get('/app/subscription')
            ->assertOk()
            ->assertSee('Paket Aktif: Free');

        $this->actingAs($this->superAdmin)
            ->get('/admin/plans')
            ->assertOk()
            ->assertSee('Basic');
    }

    public function test_free_plan_enforces_limits_and_feature_flags_per_tenant(): void
    {
        $free = Plan::where('slug', 'free')->firstOrFail();
        $free->update(['max_students' => 2, 'max_tutors' => 1]);

        $limitService = app(SubscriptionLimitService::class);
        $this->assertTrue($limitService->canCreateStudent($this->tenant));
        $this->assertFalse($limitService->hasFeature($this->tenant, Plan::FEATURE_CUSTOM_DOMAIN));

        Student::factory()->count(2)->create(['tenant_id' => $this->tenant->id]);
        Tutor::factory()->count(1)->create(['tenant_id' => $this->tenant->id]);

        $this->assertFalse($limitService->canCreateStudent($this->tenant));
        $this->assertFalse($limitService->canCreateTutor($this->tenant));

        // Import respects plan student limit
        $csvPath = tempnam(sys_get_temp_dir(), 'lbb_lim_').'.csv';
        file_put_contents($csvPath, "nama,status\nSiswa Ekstra,active\n");
        $importResult = app(StudentImportService::class)->importFromPath($this->tenant, $csvPath);
        @unlink($csvPath);

        $this->assertSame(0, $importResult['created']);
        $this->assertSame(1, $importResult['skipped']);
        $this->assertStringContainsString('Batas kuota siswa', $importResult['errors'][0]);

        // Upgrading Tenant A to Pro lifts limits without affecting Tenant B
        $tenantB = Tenant::factory()->create(['slug' => 'lbb-plans-b']);
        $pro = Plan::where('slug', 'pro')->firstOrFail();
        $limitService->assignPlan($this->tenant, $pro);

        $this->assertTrue($limitService->canCreateStudent($this->tenant, 100));
        $this->assertTrue($limitService->hasFeature($this->tenant, Plan::FEATURE_CUSTOM_DOMAIN));
        $this->assertSame('free', $tenantB->currentPlan()?->slug);
        $this->assertFalse($limitService->hasFeature($tenantB, Plan::FEATURE_CUSTOM_DOMAIN));
    }

    public function test_tenant_subscriptions_are_isolated_between_tenants(): void
    {
        $tenantB = Tenant::factory()->create(['slug' => 'lbb-sub-b']);
        $basic = Plan::where('slug', 'basic')->firstOrFail();
        $context = app(TenantContext::class);

        $context->clear();
        $subB = TenantSubscription::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'plan_id' => $basic->id,
            'status' => TenantSubscription::STATUS_ACTIVE,
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        $context->set($this->tenant);
        $this->assertFalse(TenantSubscription::all()->contains('id', $subB->id));
    }
}
