<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrudStudentResourceTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-student']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();

        app(TenantContext::class)->set($this->tenant);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_student_list_page_is_accessible(): void
    {
        $response = $this->actingAs($this->admin)->get('/app/students');

        $response->assertStatus(200);
    }

    public function test_student_create_page_is_accessible(): void
    {
        $response = $this->actingAs($this->admin)->get('/app/students/create');

        $response->assertStatus(200);
    }

    public function test_student_can_be_created(): void
    {
        $this->assertDatabaseCount('students', 0);

        Student::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Budi Santoso',
            'nis' => 'NIS-2026-001',
            'gender' => 'L',
            'school' => 'SMAN 1 Kota',
            'grade' => '12 SMA',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('students', [
            'tenant_id' => $this->tenant->id,
            'name' => 'Budi Santoso',
            'nis' => 'NIS-2026-001',
            'status' => 'active',
        ]);
    }

    public function test_student_edit_page_is_accessible(): void
    {
        $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($this->admin)->get("/app/students/{$student->id}/edit");

        $response->assertStatus(200);
    }

    public function test_student_can_be_updated(): void
    {
        $student = Student::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => 'active',
        ]);

        $student->update(['status' => 'graduated']);

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'status' => 'graduated',
        ]);
    }

    public function test_student_can_be_deleted(): void
    {
        $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);

        $student->delete();

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }

    public function test_students_are_isolated_between_tenants(): void
    {
        $context = app(TenantContext::class);

        $tenantB = Tenant::factory()->create(['slug' => 'lbb-b-student']);

        $context->clear();
        $studentB = Student::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Siswa Tenant B',
            'status' => 'active',
        ]);

        $context->set($this->tenant);

        $students = Student::all();
        $this->assertFalse($students->contains('id', $studentB->id));
    }

    public function test_student_status_defaults_to_active(): void
    {
        $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->assertSame('active', $student->status);
    }

    public function test_unauthenticated_user_cannot_access_student_resource(): void
    {
        $response = $this->get('/app/students');

        $response->assertRedirect('/app/login');
    }
}
