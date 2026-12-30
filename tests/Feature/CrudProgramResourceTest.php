<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrudProgramResourceTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-test']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();

        app(TenantContext::class)->set($this->tenant);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_program_list_page_is_accessible(): void
    {
        $response = $this->actingAs($this->admin)->get('/app/programs');

        $response->assertStatus(200);
    }

    public function test_program_create_page_is_accessible(): void
    {
        $response = $this->actingAs($this->admin)->get('/app/programs/create');

        $response->assertStatus(200);
    }

    public function test_program_can_be_created(): void
    {
        $this->actingAs($this->admin);

        $this->assertDatabaseCount('programs', 0);

        Program::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Intensif SNBT 2026',
            'level' => 'UTBK',
            'price' => 2500000,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('programs', [
            'tenant_id' => $this->tenant->id,
            'name' => 'Intensif SNBT 2026',
            'level' => 'UTBK',
        ]);
    }

    public function test_program_edit_page_is_accessible(): void
    {
        $program = Program::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($this->admin)->get("/app/programs/{$program->id}/edit");

        $response->assertStatus(200);
    }

    public function test_program_can_be_updated(): void
    {
        $program = Program::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Program Lama',
            'is_active' => true,
        ]);

        $program->update(['name' => 'Program Baru', 'is_active' => false]);

        $this->assertDatabaseHas('programs', [
            'id' => $program->id,
            'name' => 'Program Baru',
            'is_active' => false,
        ]);
    }

    public function test_program_can_be_deleted(): void
    {
        $program = Program::factory()->create(['tenant_id' => $this->tenant->id]);

        $program->delete();

        $this->assertDatabaseMissing('programs', ['id' => $program->id]);
    }

    public function test_program_slug_is_auto_generated_from_name(): void
    {
        $program = Program::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Reguler SMP Juara',
            'slug' => null,
        ]);

        $this->assertNotEmpty($program->fresh()->slug);
        $this->assertSame('reguler-smp-juara', $program->fresh()->slug);
    }

    public function test_programs_are_isolated_between_tenants(): void
    {
        $context = app(TenantContext::class);

        $tenantB = Tenant::factory()->create(['slug' => 'lbb-b']);

        // Program milik tenant lain dibuat tanpa scope
        $context->clear();
        $programB = Program::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Program Tenant B',
            'is_active' => true,
        ]);

        // Set kembali ke tenant A
        $context->set($this->tenant);

        // Program tenant B tidak boleh muncul di tenant A
        $programs = Program::all();
        $this->assertFalse($programs->contains('id', $programB->id));
    }

    public function test_unauthenticated_user_cannot_access_program_resource(): void
    {
        $response = $this->get('/app/programs');

        $response->assertRedirect('/app/login');
    }
}
