<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Program;
use App\Models\Tenant;
use App\Models\Tutor;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrudClassroomResourceTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    private Program $program;

    private Tutor $tutor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-classroom']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();

        app(TenantContext::class)->set($this->tenant);

        $this->program = Program::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->tutor = Tutor::factory()->create(['tenant_id' => $this->tenant->id]);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_classroom_list_page_is_accessible(): void
    {
        $response = $this->actingAs($this->admin)->get('/app/classrooms');

        $response->assertStatus(200);
    }

    public function test_classroom_create_page_is_accessible(): void
    {
        $response = $this->actingAs($this->admin)->get('/app/classrooms/create');

        $response->assertStatus(200);
    }

    public function test_classroom_can_be_created(): void
    {
        $this->assertDatabaseCount('classrooms', 0);

        Classroom::create([
            'tenant_id' => $this->tenant->id,
            'program_id' => $this->program->id,
            'tutor_id' => $this->tutor->id,
            'name' => 'Kelas 12 IPA A',
            'academic_year' => '2026/2027',
            'room' => 'Ruang A1',
            'capacity' => 20,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('classrooms', [
            'tenant_id' => $this->tenant->id,
            'program_id' => $this->program->id,
            'name' => 'Kelas 12 IPA A',
            'academic_year' => '2026/2027',
        ]);
    }

    public function test_classroom_edit_page_is_accessible(): void
    {
        $classroom = Classroom::factory()->create([
            'tenant_id' => $this->tenant->id,
            'program_id' => $this->program->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $response = $this->actingAs($this->admin)->get("/app/classrooms/{$classroom->id}/edit");

        $response->assertStatus(200);
    }

    public function test_classroom_can_be_updated(): void
    {
        $classroom = Classroom::factory()->create([
            'tenant_id' => $this->tenant->id,
            'program_id' => $this->program->id,
            'tutor_id' => $this->tutor->id,
            'capacity' => 20,
        ]);

        $classroom->update(['capacity' => 30, 'room' => 'Aula Utama']);

        $this->assertDatabaseHas('classrooms', [
            'id' => $classroom->id,
            'capacity' => 30,
            'room' => 'Aula Utama',
        ]);
    }

    public function test_classroom_can_be_deleted(): void
    {
        $classroom = Classroom::factory()->create([
            'tenant_id' => $this->tenant->id,
            'program_id' => $this->program->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $classroom->delete();

        $this->assertDatabaseMissing('classrooms', ['id' => $classroom->id]);
    }

    public function test_classroom_belongs_to_program(): void
    {
        $classroom = Classroom::factory()->create([
            'tenant_id' => $this->tenant->id,
            'program_id' => $this->program->id,
        ]);

        $this->assertEquals($this->program->id, $classroom->program->id);
    }

    public function test_classroom_belongs_to_tutor(): void
    {
        $classroom = Classroom::factory()->create([
            'tenant_id' => $this->tenant->id,
            'program_id' => $this->program->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $this->assertEquals($this->tutor->id, $classroom->tutor->id);
    }

    public function test_classrooms_are_isolated_between_tenants(): void
    {
        $context = app(TenantContext::class);

        $tenantB = Tenant::factory()->create(['slug' => 'lbb-b-classroom']);

        $context->clear();
        $programB = Program::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Program B',
            'is_active' => true,
        ]);
        $classroomB = Classroom::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'program_id' => $programB->id,
            'name' => 'Kelas Tenant B',
            'capacity' => 10,
            'is_active' => true,
        ]);

        $context->set($this->tenant);

        $classrooms = Classroom::all();
        $this->assertFalse($classrooms->contains('id', $classroomB->id));
    }

    public function test_unauthenticated_user_cannot_access_classroom_resource(): void
    {
        $response = $this->get('/app/classrooms');

        $response->assertRedirect('/app/login');
    }
}
