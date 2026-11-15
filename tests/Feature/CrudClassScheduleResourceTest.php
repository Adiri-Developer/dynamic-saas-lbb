<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\ClassSchedule;
use App\Models\Program;
use App\Models\Tenant;
use App\Models\Tutor;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrudClassScheduleResourceTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    private Classroom $classroom;

    private Tutor $tutor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-schedule']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();

        app(TenantContext::class)->set($this->tenant);

        $program = Program::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->tutor = Tutor::factory()->create(['tenant_id' => $this->tenant->id]);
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

    public function test_class_schedule_list_page_is_accessible(): void
    {
        $response = $this->actingAs($this->admin)->get('/app/class-schedules');

        $response->assertStatus(200);
    }

    public function test_class_schedule_create_page_is_accessible(): void
    {
        $response = $this->actingAs($this->admin)->get('/app/class-schedules/create');

        $response->assertStatus(200);
    }

    public function test_class_schedule_can_be_created(): void
    {
        $this->assertDatabaseCount('class_schedules', 0);

        ClassSchedule::create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room' => 'Ruang 101',
            'notes' => 'Sesi Matematika Dasar',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('class_schedules', [
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'day_of_week' => 1,
            'room' => 'Ruang 101',
        ]);
    }

    public function test_class_schedule_edit_page_is_accessible(): void
    {
        $schedule = ClassSchedule::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'tutor_id' => $this->tutor->id,
        ]);

        $response = $this->actingAs($this->admin)->get("/app/class-schedules/{$schedule->id}/edit");

        $response->assertStatus(200);
    }

    public function test_class_schedule_can_be_updated(): void
    {
        $schedule = ClassSchedule::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        $schedule->update([
            'day_of_week' => 2,
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        $this->assertDatabaseHas('class_schedules', [
            'id' => $schedule->id,
            'day_of_week' => 2,
        ]);
    }

    public function test_class_schedule_can_be_deleted(): void
    {
        $schedule = ClassSchedule::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $this->classroom->id,
        ]);

        $schedule->delete();

        $this->assertDatabaseMissing('class_schedules', ['id' => $schedule->id]);
    }

    public function test_class_schedules_are_isolated_between_tenants(): void
    {
        $context = app(TenantContext::class);

        $tenantB = Tenant::factory()->create(['slug' => 'lbb-b-schedule']);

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
            'is_active' => true,
        ]);
        $scheduleB = ClassSchedule::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'classroom_id' => $classroomB->id,
            'day_of_week' => 3,
            'start_time' => '13:00',
            'end_time' => '15:00',
            'is_active' => true,
        ]);

        $context->set($this->tenant);

        $schedules = ClassSchedule::all();
        $this->assertFalse($schedules->contains('id', $scheduleB->id));
    }

    public function test_unauthenticated_user_cannot_access_class_schedule_resource(): void
    {
        $response = $this->get('/app/class-schedules');

        $response->assertRedirect('/app/login');
    }
}
