<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\Student;
use App\Models\StudentRegistration;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrudRegistrationResourceTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    private Program $program;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-reg']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();

        app(TenantContext::class)->set($this->tenant);

        $this->program = Program::factory()->create(['tenant_id' => $this->tenant->id]);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_registration_list_page_is_accessible(): void
    {
        $response = $this->actingAs($this->admin)->get('/app/registrations');

        $response->assertStatus(200);
    }

    public function test_registration_create_page_is_accessible(): void
    {
        $response = $this->actingAs($this->admin)->get('/app/registrations/create');

        $response->assertStatus(200);
    }

    public function test_registration_edit_page_is_accessible(): void
    {
        $reg = StudentRegistration::factory()->create([
            'tenant_id' => $this->tenant->id,
            'program_id' => $this->program->id,
        ]);

        $response = $this->actingAs($this->admin)->get("/app/registrations/{$reg->id}/edit");

        $response->assertStatus(200);
    }

    public function test_registration_status_can_be_updated(): void
    {
        $reg = StudentRegistration::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => 'new',
        ]);

        $reg->update(['status' => 'contacted']);

        $this->assertDatabaseHas('student_registrations', [
            'id' => $reg->id,
            'status' => 'contacted',
        ]);
    }

    public function test_registration_can_be_converted_to_student(): void
    {
        $reg = StudentRegistration::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_name' => 'Calon Siswa Baru',
            'phone' => '08123456789',
            'status' => 'new',
            'school' => 'SMAN 2 Kota',
            'grade' => '11 SMA',
        ]);

        $student = $reg->convertToStudent();

        $this->assertInstanceOf(Student::class, $student);
        $this->assertEquals('Calon Siswa Baru', $student->name);
        $this->assertEquals($this->tenant->id, $student->tenant_id);

        $freshReg = $reg->fresh();
        $this->assertEquals('registered', $freshReg->status);
        $this->assertEquals($student->id, $freshReg->converted_student_id);

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'name' => 'Calon Siswa Baru',
            'tenant_id' => $this->tenant->id,
            'status' => 'active',
        ]);
    }

    public function test_registrations_are_isolated_between_tenants(): void
    {
        $context = app(TenantContext::class);

        $tenantB = Tenant::factory()->create(['slug' => 'lbb-b-reg']);

        $context->clear();
        $regB = StudentRegistration::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'student_name' => 'Pendaftar Tenant B',
            'phone' => '0899999999',
            'status' => 'new',
        ]);

        $context->set($this->tenant);

        $registrations = StudentRegistration::all();
        $this->assertFalse($registrations->contains('id', $regB->id));
    }

    public function test_unauthenticated_user_cannot_access_registration_resource(): void
    {
        $response = $this->get('/app/registrations');

        $response->assertRedirect('/app/login');
    }
}
