<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\Tenant;
use App\Models\Tutor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TenantLandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_landing_page_rendered_when_subdomain_is_active(): void
    {
        $tenant = Tenant::factory()->create([
            'name' => 'Bintang Juara LBB',
            'slug' => 'bintang',
            'phone' => '081234567890',
            'description' => 'LBB terbaik di kota',
            'is_active' => true,
        ]);

        Program::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Intensif SNBT Prestasi',
            'is_active' => true,
        ]);

        Tutor::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Ahmad Faiz, S.Si.',
            'is_active' => true,
        ]);

        $response = $this->get('http://bintang.localhost/');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Tenant/Landing')
            ->has('tenant', fn (Assert $t) => $t
                ->where('name', 'Bintang Juara LBB')
                ->where('slug', 'bintang')
                ->etc()
            )
            ->has('programs', 1)
            ->has('tutors', 1)
        );
    }

    public function test_public_user_can_submit_online_registration(): void
    {
        $tenant = Tenant::factory()->create([
            'slug' => 'prestasi',
            'is_active' => true,
        ]);

        $program = Program::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Reguler SMP',
            'is_active' => true,
        ]);

        $response = $this->post('http://prestasi.localhost/daftar', [
            'student_name' => 'Rizky Pratama',
            'phone' => '08987654321',
            'program_id' => $program->id,
            'gender' => 'L',
            'school' => 'SMPN 1',
            'grade' => '9 SMP',
            'parent_name' => 'Bapak Joko',
            'parent_phone' => '0811223344',
            'notes' => 'Ingin fokus mapel Matematika',
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('student_registrations', [
            'tenant_id' => $tenant->id,
            'program_id' => $program->id,
            'student_name' => 'Rizky Pratama',
            'phone' => '08987654321',
            'status' => 'new',
        ]);
    }

    public function test_root_without_tenant_renders_saas_platform_landing_page(): void
    {
        $tenant = Tenant::factory()->create([
            'name' => 'Demo LBB Juara',
            'slug' => 'demo-lbb',
            'is_active' => true,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('tenants', 1)
        );
    }
}
