<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SubscriptionLimitService;
use App\Services\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomDomainAndTemplatesTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-domain']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();
        app(TenantContext::class)->set($this->tenant);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_free_plan_cannot_set_custom_domain_or_premium_template(): void
    {
        $this->actingAs($this->admin)
            ->post(route('tenant.settings.update'), [
                'name' => $this->tenant->name,
                'domain' => 'bimbelku.example.com',
                'landing_template' => Tenant::TEMPLATE_CLASSIC,
            ])
            ->assertSessionHasErrors('domain');

        $this->actingAs($this->admin)
            ->post(route('tenant.settings.update'), [
                'name' => $this->tenant->name,
                'landing_template' => Tenant::TEMPLATE_MODERN,
            ])
            ->assertSessionHasErrors('landing_template');

        $this->assertNull($this->tenant->fresh()->domain);
        $this->assertSame(Tenant::TEMPLATE_CLASSIC, $this->tenant->fresh()->landing_template);
    }

    public function test_pro_plan_can_configure_custom_domain_and_resolve_tenant_from_host(): void
    {
        $pro = Plan::where('slug', 'pro')->firstOrFail();
        app(SubscriptionLimitService::class)->assignPlan($this->tenant, $pro);

        $this->actingAs($this->admin)
            ->post(route('tenant.settings.update'), [
                'name' => 'Bimbel Pro Nusantara',
                'domain' => 'HTTPS://BimbelPro.Example.ID/',
                'landing_template' => Tenant::TEMPLATE_MODERN,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->tenant->refresh();
        $this->assertSame('bimbelpro.example.id', $this->tenant->domain);
        $this->assertSame(Tenant::TEMPLATE_MODERN, $this->tenant->landing_template);

        // Host resolution via custom domain resolves the tenant and passes landing_template
        app(TenantContext::class)->clear();
        $this->get('http://bimbelpro.example.id/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Landing')
                ->where('tenant.name', 'Bimbel Pro Nusantara')
                ->where('tenant.landing_template', Tenant::TEMPLATE_MODERN)
            );
    }

    public function test_duplicate_custom_domain_is_rejected_and_downgraded_domain_stops_resolving(): void
    {
        $pro = Plan::where('slug', 'pro')->firstOrFail();
        $free = Plan::where('slug', 'free')->firstOrFail();
        app(SubscriptionLimitService::class)->assignPlan($this->tenant, $pro);

        $otherTenant = Tenant::factory()->create([
            'slug' => 'lbb-other-dom',
            'domain' => 'dipakai.example.com',
        ]);
        app(SubscriptionLimitService::class)->assignPlan($otherTenant, $pro);

        $this->actingAs($this->admin)
            ->post(route('tenant.settings.update'), [
                'name' => $this->tenant->name,
                'domain' => 'dipakai.example.com',
            ])
            ->assertSessionHasErrors('domain');

        // Downgrading tenant to free stops custom domain resolution and falls back to classic template
        $this->tenant->update([
            'domain' => 'expired.example.com',
            'landing_template' => Tenant::TEMPLATE_MINIMAL,
        ]);
        app(SubscriptionLimitService::class)->assignPlan($this->tenant, $free);

        app(TenantContext::class)->clear();
        $this->get('http://expired.example.com/')->assertNotFound();

        $this->get('http://lbb-domain.localhost/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Landing')
                ->where('tenant.landing_template', Tenant::TEMPLATE_CLASSIC)
            );
    }
}
