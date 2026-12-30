<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Services\StudentImportService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class StudentImportModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    /** @var array<int, string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-import']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();
        app(TenantContext::class)->set($this->tenant);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_admin_can_see_student_import_actions(): void
    {
        $this->actingAs($this->admin)
            ->get('/app/students')
            ->assertOk()
            ->assertSee('Import Excel')
            ->assertSee('Template Excel');
    }

    public function test_round_trip_template_xlsx_generation_and_import(): void
    {
        $service = app(StudentImportService::class);
        $binary = $service->generateTemplateXlsx();

        $path = $this->createTempFile('xlsx', $binary);
        $result = $service->importFromPath($this->tenant, $path);

        $this->assertSame(1, $result['created']);
        $this->assertSame(0, $result['skipped']);
        $this->assertEmpty($result['errors']);

        $this->assertDatabaseHas('students', [
            'tenant_id' => $this->tenant->id,
            'name' => 'Ahmad Rizky',
            'nis' => '2026001',
            'gender' => 'L',
            'school' => 'SMAN 1 Jakarta',
            'status' => 'active',
        ]);
    }

    public function test_import_xlsx_supports_shared_strings_and_sparse_columns(): void
    {
        $xlsxPath = $this->buildSharedStringsXlsx(
            ['Nama Lengkap', 'NIS', 'Jenis Kelamin', 'Status'],
            [
                ['Siti Rahma', 'NIS-01', 'Perempuan', 'Aktif'],
                ['', 'NIS-02', 'L', 'Aktif'], // missing required name -> error
                ['Budi Cahyo', 'NIS-03', 'Laki-laki', 'Lulus'],
            ]
        );

        $result = app(StudentImportService::class)->importFromPath($this->tenant, $xlsxPath);

        $this->assertSame(2, $result['created']);
        $this->assertSame(1, $result['skipped']);
        $this->assertCount(1, $result['errors']);
        $this->assertStringContainsString('Baris 3', $result['errors'][0]);

        $this->assertDatabaseHas('students', [
            'tenant_id' => $this->tenant->id,
            'name' => 'Siti Rahma',
            'nis' => 'NIS-01',
            'gender' => 'P',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('students', [
            'tenant_id' => $this->tenant->id,
            'name' => 'Budi Cahyo',
            'nis' => 'NIS-03',
            'gender' => 'L',
            'status' => 'graduated',
        ]);
    }

    public function test_import_csv_handles_bom_semicolon_and_duplicate_nis_modes(): void
    {
        Student::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Nama Lama',
            'nis' => 'S-100',
            'school' => 'Sekolah Lama',
        ]);

        $csv = "\xEF\xBB\xBFnama;nis;jenis_kelamin;sekolah;status\n"
            ."Nama Baru;S-100;P;SMAN 2;aktif\n"
            ."Dewi Lestari;S-101;P;SMPN 3;nonaktif\n";

        $path = $this->createTempFile('csv', $csv);
        $service = app(StudentImportService::class);

        // Skip duplicates mode
        $skipResult = $service->importFromPath($this->tenant, $path, false);
        $this->assertSame(1, $skipResult['created']);
        $this->assertSame(1, $skipResult['skipped']);
        $this->assertDatabaseHas('students', ['tenant_id' => $this->tenant->id, 'nis' => 'S-100', 'name' => 'Nama Lama']);
        $this->assertDatabaseHas('students', ['tenant_id' => $this->tenant->id, 'nis' => 'S-101', 'status' => 'inactive']);

        // Update existing mode
        $updateResult = $service->importFromPath($this->tenant, $path, true);
        $this->assertSame(0, $updateResult['created']);
        $this->assertSame(2, $updateResult['updated']);
        $this->assertDatabaseHas('students', [
            'tenant_id' => $this->tenant->id,
            'nis' => 'S-100',
            'name' => 'Nama Baru',
            'school' => 'SMAN 2',
        ]);
    }

    public function test_student_import_enforces_tenant_isolation(): void
    {
        $tenantB = Tenant::factory()->create(['slug' => 'lbb-import-b']);
        $context = app(TenantContext::class);

        $context->clear();
        Student::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Siswa Asli Tenant B',
            'nis' => 'SHARED-NIS',
            'status' => 'active',
        ]);

        $csv = "nama,nis,status\nSiswa Tenant A,SHARED-NIS,active\n";
        $path = $this->createTempFile('csv', $csv);

        $context->set($this->tenant);
        $result = app(StudentImportService::class)->importFromPath($this->tenant, $path, true);

        $this->assertSame(1, $result['created']);
        $this->assertSame(0, $result['updated']);

        $this->assertDatabaseHas('students', [
            'tenant_id' => $tenantB->id,
            'nis' => 'SHARED-NIS',
            'name' => 'Siswa Asli Tenant B',
        ]);
        $this->assertDatabaseHas('students', [
            'tenant_id' => $this->tenant->id,
            'nis' => 'SHARED-NIS',
            'name' => 'Siswa Tenant A',
        ]);
    }

    private function createTempFile(string $extension, string $contents): string
    {
        $base = tempnam(sys_get_temp_dir(), 'lbb_test_');
        $path = $base.'.'.$extension;
        @unlink($base);
        file_put_contents($path, $contents);
        $this->tempFiles[] = $path;

        return $path;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string>>  $rows
     */
    private function buildSharedStringsXlsx(array $headers, array $rows): string
    {
        $allRows = array_merge([$headers], $rows);
        $strings = [];
        $stringMap = [];

        $registerString = function (string $value) use (&$strings, &$stringMap): int {
            if (! array_key_exists($value, $stringMap)) {
                $stringMap[$value] = count($strings);
                $strings[] = $value;
            }

            return $stringMap[$value];
        };

        $sheetDataXml = '';
        foreach ($allRows as $rIdx => $row) {
            $excelRow = $rIdx + 1;
            $sheetDataXml .= "<row r=\"{$excelRow}\">";
            foreach ($row as $cIdx => $cellValue) {
                if ($cellValue === '') {
                    continue; // sparse column test
                }
                $colLetter = chr(ord('A') + $cIdx);
                $sstIndex = $registerString($cellValue);
                $sheetDataXml .= "<c r=\"{$colLetter}{$excelRow}\" t=\"s\"><v>{$sstIndex}</v></c>";
            }
            $sheetDataXml .= '</row>';
        }

        $sharedXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.count($strings).'" uniqueCount="'.count($strings).'">';
        foreach ($strings as $str) {
            $sharedXml .= '<si><t>'.htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></si>';
        }
        $sharedXml .= '</sst>';

        $path = $this->createTempFile('xlsx', '');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE | ZipArchive::CREATE);
        $zip->addFromString('xl/sharedStrings.xml', $sharedXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            ."<sheetData>{$sheetDataXml}</sheetData></worksheet>");
        $zip->close();

        return $path;
    }
}
