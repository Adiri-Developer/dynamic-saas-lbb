<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class StudentImportService
{
    /**
     * Header aliases mapping normalized column names to canonical Student attributes.
     *
     * @var array<string, string>
     */
    private const HEADER_ALIASES = [
        'name' => 'name',
        'nama' => 'name',
        'nama_lengkap' => 'name',
        'nama_siswa' => 'name',
        'nis' => 'nis',
        'nomor_induk' => 'nis',
        'gender' => 'gender',
        'jenis_kelamin' => 'gender',
        'jk' => 'gender',
        'school' => 'school',
        'sekolah' => 'school',
        'asal_sekolah' => 'school',
        'grade' => 'grade',
        'kelas' => 'grade',
        'jenjang' => 'grade',
        'phone' => 'phone',
        'telepon' => 'phone',
        'no_hp' => 'phone',
        'hp' => 'phone',
        'hp_siswa' => 'phone',
        'no_hp_siswa' => 'phone',
        'parent_name' => 'parent_name',
        'nama_ortu' => 'parent_name',
        'nama_orang_tua' => 'parent_name',
        'orang_tua' => 'parent_name',
        'wali' => 'parent_name',
        'parent_phone' => 'parent_phone',
        'hp_ortu' => 'parent_phone',
        'no_hp_ortu' => 'parent_phone',
        'no_wa_ortu' => 'parent_phone',
        'telepon_ortu' => 'parent_phone',
        'address' => 'address',
        'alamat' => 'address',
        'status' => 'status',
    ];

    /**
     * Import students from an .xlsx or .csv file into the given tenant.
     *
     * @return array{created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importFromPath(Tenant $tenant, string $filePath, bool $updateExisting = false): array
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw new RuntimeException('File import tidak ditemukan atau tidak dapat dibaca.');
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        $rows = match ($extension) {
            'xlsx' => $this->readXlsxRows($filePath),
            'csv', 'txt' => $this->readCsvRows($filePath),
            default => throw new RuntimeException('Format file harus .xlsx atau .csv.'),
        };

        if (empty($rows)) {
            return [
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => ['File tidak memiliki baris data.'],
            ];
        }

        $headerRow = array_shift($rows);
        $columnMap = $this->mapHeaders($headerRow);

        if (! in_array('name', $columnMap, true)) {
            return [
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => ['Kolom wajib "name" atau "nama" tidak ditemukan pada baris header.'],
            ];
        }

        $result = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        $remainingSlots = app(SubscriptionLimitService::class)->remainingStudentSlots($tenant);

        DB::transaction(function () use ($tenant, $rows, $columnMap, $updateExisting, &$remainingSlots, &$result): void {
            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2; // +1 for 0-based index, +1 for header row
                $attributes = $this->extractRowAttributes($row, $columnMap);

                // Ignore completely empty rows
                if ($this->isRowEmpty($attributes)) {
                    continue;
                }

                $validator = Validator::make($attributes, [
                    'name' => ['required', 'string', 'max:255'],
                    'nis' => ['nullable', 'string', 'max:50'],
                    'gender' => ['nullable', 'in:L,P'],
                    'school' => ['nullable', 'string', 'max:255'],
                    'grade' => ['nullable', 'string', 'max:50'],
                    'phone' => ['nullable', 'string', 'max:50'],
                    'parent_name' => ['nullable', 'string', 'max:255'],
                    'parent_phone' => ['nullable', 'string', 'max:50'],
                    'address' => ['nullable', 'string'],
                    'status' => ['required', 'in:active,inactive,graduated'],
                ]);

                if ($validator->fails()) {
                    $result['skipped']++;
                    $result['errors'][] = "Baris {$rowNumber}: ".implode(', ', $validator->errors()->all());

                    continue;
                }

                $validated = $validator->validated();
                $nis = $validated['nis'] ?? null;

                if ($nis !== null && $nis !== '') {
                    $existing = Student::withoutGlobalScopes()
                        ->where('tenant_id', $tenant->id)
                        ->where('nis', $nis)
                        ->first();

                    if ($existing) {
                        if ($updateExisting) {
                            $existing->update($validated);
                            $result['updated']++;
                        } else {
                            $result['skipped']++;
                            $result['errors'][] = "Baris {$rowNumber}: NIS {$nis} sudah terdaftar.";
                        }

                        continue;
                    }
                }

                if ($remainingSlots !== null && $remainingSlots <= 0) {
                    $result['skipped']++;
                    $result['errors'][] = "Baris {$rowNumber}: Batas kuota siswa paket langganan telah tercapai.";

                    continue;
                }

                Student::withoutGlobalScopes()->create([
                    ...$validated,
                    'tenant_id' => $tenant->id,
                ]);
                $result['created']++;
                if ($remainingSlots !== null) {
                    $remainingSlots--;
                }
            }
        });

        return $result;
    }

    /**
     * Generate a minimal valid .xlsx template binary string with headers and one sample row.
     */
    public function generateTemplateXlsx(): string
    {
        $headers = [
            'nama',
            'nis',
            'jenis_kelamin',
            'sekolah',
            'kelas',
            'hp_siswa',
            'nama_ortu',
            'hp_ortu',
            'alamat',
            'status',
        ];

        $sample = [
            'Ahmad Rizky',
            '2026001',
            'L',
            'SMAN 1 Jakarta',
            '12 IPA',
            '081234567890',
            'Budi Santoso',
            '081298765432',
            'Jl. Merdeka No. 10',
            'active',
        ];

        $sheetRows = [$headers, $sample];
        $sheetDataXml = '';

        foreach ($sheetRows as $rIdx => $cells) {
            $excelRow = $rIdx + 1;
            $sheetDataXml .= "<row r=\"{$excelRow}\">";
            foreach ($cells as $cIdx => $value) {
                $colRef = $this->columnIndexToLetter($cIdx).$excelRow;
                $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $sheetDataXml .= "<c r=\"{$colRef}\" t=\"inlineStr\"><is><t>{$escaped}</t></is></c>";
            }
            $sheetDataXml .= '</row>';
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'lbb_tpl_');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk template Excel.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Gagal membuat arsip template XLSX.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Siswa" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>');

        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            ."<sheetData>{$sheetDataXml}</sheetData>"
            .'</worksheet>');

        $zip->close();

        $binary = file_get_contents($tempPath);
        @unlink($tempPath);

        return $binary === false ? '' : $binary;
    }

    /**
     * Read rows from the first worksheet of an .xlsx file safely without external XML entities.
     *
     * @return array<int, array<int, string>>
     */
    private function readXlsxRows(string $filePath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('File Excel (.xlsx) tidak valid atau rusak.');
        }

        try {
            $sharedStrings = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedXml !== false) {
                $sst = $this->parseXmlSafely($sharedXml);
                if ($sst !== null) {
                    foreach ($sst->si as $si) {
                        if (isset($si->t)) {
                            $sharedStrings[] = (string) $si->t;
                        } else {
                            $text = '';
                            foreach ($si->r as $run) {
                                $text .= (string) ($run->t ?? '');
                            }
                            $sharedStrings[] = $text;
                        }
                    }
                }
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                throw new RuntimeException('Worksheet pertama (sheet1.xml) tidak ditemukan di dalam file Excel.');
            }

            $sheet = $this->parseXmlSafely($sheetXml);
            if ($sheet === null || ! isset($sheet->sheetData->row)) {
                return [];
            }

            $rows = [];
            foreach ($sheet->sheetData->row as $xmlRow) {
                $rowData = [];
                $fallbackIndex = 0;

                foreach ($xmlRow->c as $cell) {
                    $ref = (string) ($cell['r'] ?? '');
                    $colIndex = $ref !== '' ? $this->cellRefToColumnIndex($ref) : $fallbackIndex;
                    $type = (string) ($cell['t'] ?? '');

                    $value = match ($type) {
                        's' => $sharedStrings[(int) ((string) ($cell->v ?? -1))] ?? '',
                        'inlineStr' => (string) ($cell->is->t ?? ''),
                        'str', 'b' => (string) ($cell->v ?? ''),
                        default => (string) ($cell->v ?? ''),
                    };

                    $rowData[$colIndex] = trim($value);
                    $fallbackIndex = $colIndex + 1;
                }

                if (! empty($rowData)) {
                    $maxCol = max(array_keys($rowData));
                    $normalized = [];
                    for ($i = 0; $i <= $maxCol; $i++) {
                        $normalized[$i] = $rowData[$i] ?? '';
                    }
                    $rows[] = $normalized;
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * Read rows from a CSV file (handles UTF-8 BOM and semicolon or comma delimiters).
     *
     * @return array<int, array<int, string>>
     */
    private function readCsvRows(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuka file CSV.');
        }

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                return [];
            }

            // Strip UTF-8 BOM if present
            $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine) ?? $firstLine;
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

            rewind($handle);
            $rows = [];
            $isFirst = true;

            while (($line = fgetcsv($handle, 0, $delimiter)) !== false) {
                if ($isFirst) {
                    $isFirst = false;
                    if (isset($line[0])) {
                        $line[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $line[0]) ?? (string) $line[0];
                    }
                }

                $rows[] = array_map(fn ($value): string => trim((string) ($value ?? '')), $line);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Map raw header cells to canonical Student attribute keys.
     *
     * @param  array<int, string>  $headerRow
     * @return array<int, string|null>
     */
    private function mapHeaders(array $headerRow): array
    {
        $map = [];

        foreach ($headerRow as $idx => $header) {
            $normalized = strtolower(trim($header));
            $normalized = preg_replace('/[^a-z0-9]+/', '_', $normalized) ?? $normalized;
            $normalized = trim($normalized, '_');

            $map[$idx] = self::HEADER_ALIASES[$normalized] ?? null;
        }

        return $map;
    }

    /**
     * Build normalized Student attribute array from a raw spreadsheet row.
     *
     * @param  array<int, string>  $row
     * @param  array<int, string|null>  $columnMap
     * @return array<string, string|null>
     */
    private function extractRowAttributes(array $row, array $columnMap): array
    {
        $attributes = [
            'name' => null,
            'nis' => null,
            'gender' => null,
            'school' => null,
            'grade' => null,
            'phone' => null,
            'parent_name' => null,
            'parent_phone' => null,
            'address' => null,
            'status' => 'active',
        ];

        foreach ($columnMap as $colIndex => $field) {
            if ($field === null) {
                continue;
            }

            $raw = trim((string) ($row[$colIndex] ?? ''));
            if ($raw === '') {
                continue;
            }

            $attributes[$field] = match ($field) {
                'gender' => $this->normalizeGender($raw),
                'status' => $this->normalizeStatus($raw),
                default => $raw,
            };
        }

        return $attributes;
    }

    /**
     * Determine whether every field (except default status) is empty.
     *
     * @param  array<string, string|null>  $attributes
     */
    private function isRowEmpty(array $attributes): bool
    {
        foreach ($attributes as $key => $value) {
            if ($key === 'status') {
                continue;
            }

            if ($value !== null && trim($value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function normalizeGender(string $value): string
    {
        $lower = strtolower(trim($value));

        return match ($lower) {
            'l', 'lk', 'laki-laki', 'laki', 'male', 'm' => 'L',
            'p', 'pr', 'perempuan', 'female', 'f' => 'P',
            default => strtoupper(trim($value)),
        };
    }

    private function normalizeStatus(string $value): string
    {
        $lower = strtolower(trim($value));

        return match ($lower) {
            'active', 'aktif' => 'active',
            'inactive', 'tidak aktif', 'nonaktif', 'non-aktif' => 'inactive',
            'graduated', 'lulus' => 'graduated',
            default => $lower,
        };
    }

    private function cellRefToColumnIndex(string $cellRef): int
    {
        if (! preg_match('/^([A-Za-z]+)/', $cellRef, $matches)) {
            return 0;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;
        $length = strlen($letters);

        for ($i = 0; $i < $length; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }

    private function columnIndexToLetter(int $index): string
    {
        $letter = '';
        $index += 1;

        while ($index > 0) {
            $remainder = ($index - 1) % 26;
            $letter = chr(ord('A') + $remainder).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private function parseXmlSafely(string $xml): ?SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $element = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

            return $element instanceof SimpleXMLElement ? $element : null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
