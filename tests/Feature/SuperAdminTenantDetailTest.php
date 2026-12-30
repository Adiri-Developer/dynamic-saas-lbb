<?php

namespace Tests\Feature;

use App\Filament\Resources\Tenants\Pages\ViewTenant;
use App\Filament\Resources\Tenants\RelationManagers\ClassroomsRelationManager;
use App\Filament\Resources\Tenants\RelationManagers\ProgramsRelationManager;
use App\Filament\Resources\Tenants\RelationManagers\RegistrationsRelationManager;
use App\Filament\Resources\Tenants\RelationManagers\SchedulesRelationManager;
use App\Filament\Resources\Tenants\RelationManagers\StudentsRelationManager;
use App\Filament\Resources\Tenants\RelationManagers\TutorsRelationManager;
use App\Filament\Resources\Tenants\RelationManagers\UsersRelationManager;
use App\Models\Classroom;
use App\Models\ClassSchedule;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentRegistration;
use App\Models\Tenant;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SuperAdminTenantDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'is_super_admin' => true,
            'tenant_id' => null,
        ]);
    }

    public function test_superadmin_can_access_tenants_list_page(): void
    {
        $tenant = Tenant::factory()->create([
            'name' => 'Bimbel Hebat Juara',
            'slug' => 'hebat-juara',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get('/admin/tenants');

        $response->assertSuccessful();
        $response->assertSee('Bimbel Hebat Juara');
        $response->assertSee('hebat-juara');
    }

    public function test_superadmin_can_access_tenant_detail_view_page(): void
    {
        $tenant = Tenant::factory()->create([
            'name' => 'Bimbel Teladan Prestasi',
            'slug' => 'teladan-prestasi',
            'phone' => '081234567890',
            'address' => 'Jl. Pendidikan No. 45',
            'description' => 'LBB persiapan masuk PTN favorit',
        ]);

        $tutor = Tutor::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Dr. Bambang Pamungkas',
            'subjects' => 'Fisika & Matematika',
        ]);

        $program = Program::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Intensif SNBT 2026',
        ]);

        $classroom = Classroom::factory()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'tutor_id' => $tutor->id,
            'name' => 'Kelas 12 IPA Unggulan',
        ]);

        $schedule = ClassSchedule::create([
            'tenant_id' => $tenant->id,
            'classroom_id' => $classroom->id,
            'tutor_id' => $tutor->id,
            'day_of_week' => 1,
            'start_time' => '16:00:00',
            'end_time' => '17:30:00',
            'room' => 'Ruang Teori 1',
            'is_active' => true,
        ]);

        $student = Student::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Rizky Alamsyah',
        ]);

        $registration = StudentRegistration::factory()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'student_name' => 'Farhan Nugraha',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get("/admin/tenants/{$tenant->id}");

        $response->assertSuccessful();
        $response->assertSee('Bimbel Teladan Prestasi');
        $response->assertSee('teladan-prestasi');
        $response->assertSee('081234567890');
        $response->assertSee('Jl. Pendidikan No. 45');
        $response->assertSee('LBB persiapan masuk PTN favorit');
        $response->assertSee('Tentor / Pengajar');
        $response->assertSee('Jadwal Belajar');
        $response->assertSee('Kelas');
        $response->assertSee('Siswa');
        $response->assertSee('Program Belajar');
        $response->assertSee('Pendaftaran Siswa');
    }

    public function test_tenant_schedules_relationship_works(): void
    {
        $tenantA = Tenant::factory()->create(['slug' => 'bimbel-a']);
        $tenantB = Tenant::factory()->create(['slug' => 'bimbel-b']);

        $programA = Program::factory()->create(['tenant_id' => $tenantA->id]);
        $classA = Classroom::factory()->create(['tenant_id' => $tenantA->id, 'program_id' => $programA->id]);

        $programB = Program::factory()->create(['tenant_id' => $tenantB->id]);
        $classB = Classroom::factory()->create(['tenant_id' => $tenantB->id, 'program_id' => $programB->id]);

        $scheduleA = ClassSchedule::create([
            'tenant_id' => $tenantA->id,
            'classroom_id' => $classA->id,
            'day_of_week' => 2,
            'start_time' => '14:00',
            'end_time' => '15:30',
        ]);

        $scheduleB = ClassSchedule::create([
            'tenant_id' => $tenantB->id,
            'classroom_id' => $classB->id,
            'day_of_week' => 3,
            'start_time' => '16:00',
            'end_time' => '17:30',
        ]);

        $this->assertTrue($tenantA->schedules->contains($scheduleA));
        $this->assertFalse($tenantA->schedules->contains($scheduleB));
        $this->assertCount(1, $tenantA->schedules);

        $this->assertTrue($tenantB->schedules->contains($scheduleB));
        $this->assertFalse($tenantB->schedules->contains($scheduleA));
        $this->assertCount(1, $tenantB->schedules);
    }

    public function test_schedules_relation_manager_renders_schedules(): void
    {
        $tenant = Tenant::factory()->create();
        $program = Program::factory()->create(['tenant_id' => $tenant->id]);
        $tutor = Tutor::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Tutor Matematika']);
        $classroom = Classroom::factory()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'tutor_id' => $tutor->id,
            'name' => 'Kelas Intensif Pagi',
        ]);

        $schedule = ClassSchedule::create([
            'tenant_id' => $tenant->id,
            'classroom_id' => $classroom->id,
            'tutor_id' => $tutor->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '09:30',
            'room' => 'Ruang 101',
        ]);

        Livewire::actingAs($this->superAdmin);

        Livewire::test(SchedulesRelationManager::class, [
            'ownerRecord' => $tenant,
            'pageClass' => ViewTenant::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$schedule]);
    }

    public function test_superadmin_can_create_schedule_via_relation_manager(): void
    {
        $tenant = Tenant::factory()->create();
        $program = Program::factory()->create(['tenant_id' => $tenant->id]);
        $tutor = Tutor::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Tutor Kimia']);
        $classroom = Classroom::factory()->create([
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'name' => 'Kelas 11 IPA Sore',
        ]);

        Livewire::actingAs($this->superAdmin);

        Livewire::test(SchedulesRelationManager::class, [
            'ownerRecord' => $tenant,
            'pageClass' => ViewTenant::class,
        ])
            ->callTableAction('create', data: [
                'classroom_id' => $classroom->id,
                'tutor_id' => $tutor->id,
                'day_of_week' => 3,
                'start_time' => '15:00',
                'end_time' => '16:30',
                'room' => 'Lab IPA 2',
                'notes' => 'Praktikum dan latihan soal',
                'is_active' => true,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('class_schedules', [
            'tenant_id' => $tenant->id,
            'classroom_id' => $classroom->id,
            'tutor_id' => $tutor->id,
            'day_of_week' => 3,
            'room' => 'Lab IPA 2',
        ]);
    }

    public function test_superadmin_can_create_tutor_via_relation_manager(): void
    {
        $tenant = Tenant::factory()->create();

        Livewire::actingAs($this->superAdmin);

        Livewire::test(TutorsRelationManager::class, [
            'ownerRecord' => $tenant,
            'pageClass' => ViewTenant::class,
        ])
            ->callTableAction('create', data: [
                'name' => 'Siti Nurhaliza, M.Pd.',
                'email' => 'siti@example.com',
                'phone' => '081299887766',
                'subjects' => 'Bahasa Inggris & TOEFL',
                'is_active' => true,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('tutors', [
            'tenant_id' => $tenant->id,
            'name' => 'Siti Nurhaliza, M.Pd.',
            'subjects' => 'Bahasa Inggris & TOEFL',
        ]);
    }

    public function test_all_relation_managers_render_correctly(): void
    {
        $tenant = Tenant::factory()->create();
        $program = Program::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Program Kedinasan']);
        $classroom = Classroom::factory()->create(['tenant_id' => $tenant->id, 'program_id' => $program->id, 'name' => 'Kelas Taruna A']);
        $student = Student::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Siswa Taruna 1']);
        $registration = StudentRegistration::factory()->create(['tenant_id' => $tenant->id, 'program_id' => $program->id, 'student_name' => 'Calon Taruna 1']);
        $tenantUser = User::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Admin Cabang']);

        Livewire::actingAs($this->superAdmin);

        Livewire::test(ClassroomsRelationManager::class, ['ownerRecord' => $tenant, 'pageClass' => ViewTenant::class])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$classroom]);

        Livewire::test(StudentsRelationManager::class, ['ownerRecord' => $tenant, 'pageClass' => ViewTenant::class])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$student]);

        Livewire::test(ProgramsRelationManager::class, ['ownerRecord' => $tenant, 'pageClass' => ViewTenant::class])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$program]);

        Livewire::test(RegistrationsRelationManager::class, ['ownerRecord' => $tenant, 'pageClass' => ViewTenant::class])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$registration]);

        Livewire::test(UsersRelationManager::class, ['ownerRecord' => $tenant, 'pageClass' => ViewTenant::class])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$tenantUser]);
    }

    public function test_tutors_relation_manager_renders_tutors(): void
    {
        $tenant = Tenant::factory()->create();
        $tutor = Tutor::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Kak Andi Biologi',
            'subjects' => 'Biologi SMA',
        ]);

        Livewire::actingAs($this->superAdmin);

        Livewire::test(TutorsRelationManager::class, [
            'ownerRecord' => $tenant,
            'pageClass' => ViewTenant::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$tutor]);
    }

    public function test_non_superadmin_cannot_access_tenant_detail(): void
    {
        $tenant = Tenant::factory()->create();
        $regularUser = User::factory()->create([
            'is_super_admin' => false,
            'tenant_id' => $tenant->id,
        ]);

        $response = $this->actingAs($regularUser)
            ->get("/admin/tenants/{$tenant->id}");

        $response->assertForbidden();
    }
}
