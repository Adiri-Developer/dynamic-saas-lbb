<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\Tutor;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrudTutorResourceTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-tutor']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();

        app(TenantContext::class)->set($this->tenant);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_tutor_list_page_is_accessible(): void
    {
        $response = $this->actingAs($this->admin)->get('/app/tutors');

        $response->assertStatus(200);
    }

    public function test_tutor_create_page_is_accessible(): void
    {
        $response = $this->actingAs($this->admin)->get('/app/tutors/create');

        $response->assertStatus(200);
    }

    public function test_tutor_can_be_created(): void
    {
        $this->assertDatabaseCount('tutors', 0);

        Tutor::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Siti Rahayu, S.Pd.',
            'email' => 'siti@lbb.test',
            'phone' => '081234567890',
            'subjects' => 'Matematika, Fisika',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('tutors', [
            'tenant_id' => $this->tenant->id,
            'name' => 'Siti Rahayu, S.Pd.',
            'email' => 'siti@lbb.test',
            'is_active' => true,
        ]);
    }

    public function test_tutor_edit_page_is_accessible(): void
    {
        $tutor = Tutor::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($this->admin)->get("/app/tutors/{$tutor->id}/edit");

        $response->assertStatus(200);
    }

    public function test_tutor_can_be_updated(): void
    {
        $tutor = Tutor::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_active' => true,
        ]);

        $tutor->update(['subjects' => 'Kimia, Biologi', 'is_active' => false]);

        $this->assertDatabaseHas('tutors', [
            'id' => $tutor->id,
            'subjects' => 'Kimia, Biologi',
            'is_active' => false,
        ]);
    }

    public function test_tutor_can_be_deleted(): void
    {
        $tutor = Tutor::factory()->create(['tenant_id' => $this->tenant->id]);

        $tutor->delete();

        $this->assertDatabaseMissing('tutors', ['id' => $tutor->id]);
    }

    public function test_tutors_are_isolated_between_tenants(): void
    {
        $context = app(TenantContext::class);

        $tenantB = Tenant::factory()->create(['slug' => 'lbb-b-tutor']);

        $context->clear();
        $tutorB = Tutor::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Tutor Tenant B',
            'is_active' => true,
        ]);

        $context->set($this->tenant);

        $tutors = Tutor::all();
        $this->assertFalse($tutors->contains('id', $tutorB->id));
    }

    public function test_tutor_is_active_by_default(): void
    {
        $tutor = Tutor::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->assertTrue($tutor->is_active);
    }

    public function test_unauthenticated_user_cannot_access_tutor_resource(): void
    {
        $response = $this->get('/app/tutors');

        $response->assertRedirect('/app/login');
    }
}
