<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Tenant;
use App\Models\TutorPayroll;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * Build a complete operational summary for a tenant and billing/report period.
     *
     * @return array{
     *     period: array{month: int, year: int, label: string},
     *     students: array{active: int, inactive: int, total: int, new_this_month: int, by_program: array<int, array{program_name: string, students_count: int}>},
     *     revenue: array{paid: float, outstanding: float, pending_verification: float, total_billed: float, paid_count: int, unpaid_count: int, total_invoices: int, collection_rate: float, trend: array<int, array{label: string, month: int, year: int, amount: float}>},
     *     attendance: array{sessions_total: int, sessions_completed: int, sessions_cancelled: int, student_present: int, student_excused: int, student_sick: int, student_absent: int, student_total: int, student_rate: float, tutor_present: int, tutor_substitute: int, tutor_absent: int, tutor_rate: float},
     *     payroll: array{paid: float, approved: float, draft: float, total: float, net_cashflow: float}
     * }
     */
    public function getOperationalSummary(Tenant $tenant, int $month, int $year): array
    {
        $periodStart = Carbon::create($year, $month, 1)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();
        $monthLabel = (Invoice::MONTH_LABELS[$month] ?? (string) $month).' '.$year;

        return [
            'period' => [
                'month' => $month,
                'year' => $year,
                'label' => $monthLabel,
            ],
            'students' => $this->getStudentStats($tenant, $periodStart, $periodEnd),
            'revenue' => $this->getRevenueStats($tenant, $month, $year),
            'attendance' => $this->getAttendanceStats($tenant, $periodStart, $periodEnd),
            'payroll' => $this->getPayrollStats($tenant, $month, $year),
        ];
    }

    /**
     * Compute active student statistics and enrollment breakdown by program.
     *
     * @return array{active: int, inactive: int, total: int, new_this_month: int, by_program: array<int, array{program_name: string, students_count: int}>}
     */
    public function getStudentStats(Tenant $tenant, Carbon $periodStart, Carbon $periodEnd): array
    {
        $statusCounts = Student::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $active = (int) ($statusCounts['active'] ?? 0);
        $total = (int) $statusCounts->sum();
        $inactive = max(0, $total - $active);

        $newThisMonth = Student::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereBetween('created_at', [$periodStart->copy()->startOfDay(), $periodEnd->copy()->endOfDay()])
            ->count();

        $byProgram = Program::withoutGlobalScopes()
            ->where('programs.tenant_id', $tenant->id)
            ->leftJoin('classrooms', function ($join) use ($tenant): void {
                $join->on('classrooms.program_id', '=', 'programs.id')
                    ->where('classrooms.tenant_id', '=', $tenant->id);
            })
            ->leftJoin('classroom_student', 'classroom_student.classroom_id', '=', 'classrooms.id')
            ->leftJoin('students', function ($join) use ($tenant): void {
                $join->on('students.id', '=', 'classroom_student.student_id')
                    ->where('students.tenant_id', '=', $tenant->id)
                    ->where('students.status', '=', 'active');
            })
            ->selectRaw('programs.id, programs.name, COUNT(DISTINCT students.id) as students_count')
            ->groupBy('programs.id', 'programs.name')
            ->orderByDesc('students_count')
            ->get()
            ->map(fn ($row): array => [
                'program_name' => (string) $row->name,
                'students_count' => (int) $row->students_count,
            ])
            ->values()
            ->all();

        return [
            'active' => $active,
            'inactive' => $inactive,
            'total' => $total,
            'new_this_month' => $newThisMonth,
            'by_program' => $byProgram,
        ];
    }

    /**
     * Compute invoice revenue statistics and a 6-month paid revenue trend.
     *
     * @return array{paid: float, outstanding: float, pending_verification: float, total_billed: float, paid_count: int, unpaid_count: int, total_invoices: int, collection_rate: float, trend: array<int, array{label: string, month: int, year: int, amount: float}>}
     */
    public function getRevenueStats(Tenant $tenant, int $month, int $year): array
    {
        $grouped = Invoice::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('period_month', $month)
            ->where('period_year', $year)
            ->selectRaw('status, COUNT(*) as count_total, COALESCE(SUM(amount), 0) as sum_amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $paid = (float) ($grouped->get(Invoice::STATUS_PAID)?->sum_amount ?? 0);
        $paidCount = (int) ($grouped->get(Invoice::STATUS_PAID)?->count_total ?? 0);

        $pendingAmount = (float) ($grouped->get(Invoice::STATUS_PENDING_VERIFICATION)?->sum_amount ?? 0);
        $pendingCount = (int) ($grouped->get(Invoice::STATUS_PENDING_VERIFICATION)?->count_total ?? 0);

        $unpaidAmount = (float) ($grouped->get(Invoice::STATUS_UNPAID)?->sum_amount ?? 0);
        $unpaidCount = (int) ($grouped->get(Invoice::STATUS_UNPAID)?->count_total ?? 0);

        $overdueAmount = (float) ($grouped->get(Invoice::STATUS_OVERDUE)?->sum_amount ?? 0);
        $overdueCount = (int) ($grouped->get(Invoice::STATUS_OVERDUE)?->count_total ?? 0);

        $outstanding = $unpaidAmount + $overdueAmount + $pendingAmount;
        $totalBilled = $paid + $outstanding;
        $totalInvoices = $paidCount + $unpaidCount + $overdueCount + $pendingCount;
        $collectionRate = $totalBilled > 0 ? round(($paid / $totalBilled) * 100, 1) : 0.0;

        $trend = $this->getRevenueTrend($tenant, $month, $year, 6);

        return [
            'paid' => $paid,
            'outstanding' => $outstanding,
            'pending_verification' => $pendingAmount,
            'total_billed' => $totalBilled,
            'paid_count' => $paidCount,
            'unpaid_count' => $unpaidCount + $overdueCount + $pendingCount,
            'total_invoices' => $totalInvoices,
            'collection_rate' => $collectionRate,
            'trend' => $trend,
        ];
    }

    /**
     * Compute student and tutor attendance statistics for a date range.
     *
     * @return array{sessions_total: int, sessions_completed: int, sessions_cancelled: int, student_present: int, student_excused: int, student_sick: int, student_absent: int, student_total: int, student_rate: float, tutor_present: int, tutor_substitute: int, tutor_absent: int, tutor_rate: float}
     */
    public function getAttendanceStats(Tenant $tenant, Carbon $periodStart, Carbon $periodEnd): array
    {
        $startDate = $periodStart->toDateString();
        $endDate = $periodEnd->toDateString();

        $sessionRows = ClassSession::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereBetween('session_date', [$startDate, $endDate])
            ->selectRaw('status, tutor_status, COUNT(*) as aggregate')
            ->groupBy('status', 'tutor_status')
            ->get();

        $sessionsTotal = (int) $sessionRows->sum('aggregate');
        $sessionsCompleted = (int) $sessionRows->where('status', ClassSession::STATUS_COMPLETED)->sum('aggregate');
        $sessionsCancelled = (int) $sessionRows->where('status', ClassSession::STATUS_CANCELLED)->sum('aggregate');

        $nonCancelled = $sessionRows->where('status', '!=', ClassSession::STATUS_CANCELLED);
        $tutorPresent = (int) $nonCancelled->where('tutor_status', ClassSession::TUTOR_STATUS_PRESENT)->sum('aggregate');
        $tutorSubstitute = (int) $nonCancelled->where('tutor_status', ClassSession::TUTOR_STATUS_SUBSTITUTE)->sum('aggregate');
        $tutorAbsent = (int) $nonCancelled->where('tutor_status', ClassSession::TUTOR_STATUS_ABSENT)->sum('aggregate');
        $tutorDenom = $tutorPresent + $tutorSubstitute + $tutorAbsent;
        $tutorRate = $tutorDenom > 0 ? round((($tutorPresent + $tutorSubstitute) / $tutorDenom) * 100, 1) : 0.0;

        $studentCounts = StudentAttendance::withoutGlobalScopes()
            ->join('class_sessions', 'class_sessions.id', '=', 'student_attendances.class_session_id')
            ->where('student_attendances.tenant_id', $tenant->id)
            ->where('class_sessions.tenant_id', $tenant->id)
            ->whereBetween('class_sessions.session_date', [$startDate, $endDate])
            ->where('class_sessions.status', '!=', ClassSession::STATUS_CANCELLED)
            ->selectRaw('student_attendances.status, COUNT(*) as aggregate')
            ->groupBy('student_attendances.status')
            ->pluck('aggregate', 'status');

        $studentPresent = (int) ($studentCounts[StudentAttendance::STATUS_PRESENT] ?? 0);
        $studentExcused = (int) ($studentCounts[StudentAttendance::STATUS_EXCUSED] ?? 0);
        $studentSick = (int) ($studentCounts[StudentAttendance::STATUS_SICK] ?? 0);
        $studentAbsent = (int) ($studentCounts[StudentAttendance::STATUS_ABSENT] ?? 0);
        $studentTotal = $studentPresent + $studentExcused + $studentSick + $studentAbsent;
        $studentRate = $studentTotal > 0 ? round(($studentPresent / $studentTotal) * 100, 1) : 0.0;

        return [
            'sessions_total' => $sessionsTotal,
            'sessions_completed' => $sessionsCompleted,
            'sessions_cancelled' => $sessionsCancelled,
            'student_present' => $studentPresent,
            'student_excused' => $studentExcused,
            'student_sick' => $studentSick,
            'student_absent' => $studentAbsent,
            'student_total' => $studentTotal,
            'student_rate' => $studentRate,
            'tutor_present' => $tutorPresent,
            'tutor_substitute' => $tutorSubstitute,
            'tutor_absent' => $tutorAbsent,
            'tutor_rate' => $tutorRate,
        ];
    }

    /**
     * Compute tutor payroll outflow summary for the period.
     *
     * @return array{paid: float, approved: float, draft: float, total: float, net_cashflow: float}
     */
    public function getPayrollStats(Tenant $tenant, int $month, int $year): array
    {
        $payrollTotals = TutorPayroll::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('period_month', $month)
            ->where('period_year', $year)
            ->selectRaw('status, COALESCE(SUM(total_amount), 0) as sum_amount')
            ->groupBy('status')
            ->pluck('sum_amount', 'status');

        $paid = (float) ($payrollTotals[TutorPayroll::STATUS_PAID] ?? 0);
        $approved = (float) ($payrollTotals[TutorPayroll::STATUS_APPROVED] ?? 0);
        $draft = (float) ($payrollTotals[TutorPayroll::STATUS_DRAFT] ?? 0);

        $revenuePaid = (float) Invoice::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('period_month', $month)
            ->where('period_year', $year)
            ->where('status', Invoice::STATUS_PAID)
            ->sum('amount');

        return [
            'paid' => $paid,
            'approved' => $approved,
            'draft' => $draft,
            'total' => $paid + $approved + $draft,
            'net_cashflow' => $revenuePaid - $paid,
        ];
    }

    /**
     * Build CSV content for the operational report (with UTF-8 BOM and formula neutralization).
     */
    public function exportSummaryCsv(Tenant $tenant, int $month, int $year): string
    {
        $summary = $this->getOperationalSummary($tenant, $month, $year);

        $rows = [
            ['Kategori', 'Metrik', 'Nilai'],
            ['Periode', 'Bulan/Tahun', $summary['period']['label']],
            ['Siswa', 'Siswa Aktif', (string) $summary['students']['active']],
            ['Siswa', 'Siswa Non-Aktif', (string) $summary['students']['inactive']],
            ['Siswa', 'Total Siswa', (string) $summary['students']['total']],
            ['Siswa', 'Siswa Baru Bulan Ini', (string) $summary['students']['new_this_month']],
            ['Pemasukan', 'Tagihan Lunas (Rp)', number_format($summary['revenue']['paid'], 2, '.', '')],
            ['Pemasukan', 'Tunggakan / Belum Lunas (Rp)', number_format($summary['revenue']['outstanding'], 2, '.', '')],
            ['Pemasukan', 'Menunggu Verifikasi (Rp)', number_format($summary['revenue']['pending_verification'], 2, '.', '')],
            ['Pemasukan', 'Total Tagihan (Rp)', number_format($summary['revenue']['total_billed'], 2, '.', '')],
            ['Pemasukan', 'Tingkat Pelunasan (%)', (string) $summary['revenue']['collection_rate']],
            ['Kehadiran', 'Total Sesi', (string) $summary['attendance']['sessions_total']],
            ['Kehadiran', 'Sesi Selesai', (string) $summary['attendance']['sessions_completed']],
            ['Kehadiran', 'Sesi Dibatalkan', (string) $summary['attendance']['sessions_cancelled']],
            ['Kehadiran', 'Siswa Hadir', (string) $summary['attendance']['student_present']],
            ['Kehadiran', 'Siswa Izin', (string) $summary['attendance']['student_excused']],
            ['Kehadiran', 'Siswa Sakit', (string) $summary['attendance']['student_sick']],
            ['Kehadiran', 'Siswa Alpa', (string) $summary['attendance']['student_absent']],
            ['Kehadiran', 'Tingkat Kehadiran Siswa (%)', (string) $summary['attendance']['student_rate']],
            ['Kehadiran', 'Tutor Hadir', (string) $summary['attendance']['tutor_present']],
            ['Kehadiran', 'Tutor Pengganti', (string) $summary['attendance']['tutor_substitute']],
            ['Kehadiran', 'Tutor Tidak Hadir', (string) $summary['attendance']['tutor_absent']],
            ['Kehadiran', 'Tingkat Kehadiran Tutor (%)', (string) $summary['attendance']['tutor_rate']],
            ['Gaji Tutor', 'Sudah Dibayar (Rp)', number_format($summary['payroll']['paid'], 2, '.', '')],
            ['Gaji Tutor', 'Disetujui (Rp)', number_format($summary['payroll']['approved'], 2, '.', '')],
            ['Gaji Tutor', 'Draft (Rp)', number_format($summary['payroll']['draft'], 2, '.', '')],
            ['Arus Kas', 'Arus Kas Bersih (Rp)', number_format($summary['payroll']['net_cashflow'], 2, '.', '')],
        ];

        foreach ($summary['students']['by_program'] as $programRow) {
            $rows[] = ['Siswa per Program', $programRow['program_name'], (string) $programRow['students_count']];
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");

        foreach ($rows as $row) {
            fputcsv($stream, array_map([$this, 'sanitizeCsvCell'], $row));
        }

        rewind($stream);
        $csv = stream_get_contents($stream) ?: '';
        fclose($stream);

        return $csv;
    }

    /**
     * Fetch paid revenue for the trailing N months ending at (month, year) in a single grouped query.
     *
     * @return array<int, array{label: string, month: int, year: int, amount: float}>
     */
    private function getRevenueTrend(Tenant $tenant, int $month, int $year, int $monthsBack): array
    {
        $end = Carbon::create($year, $month, 1)->startOfMonth();
        /** @var Collection<int, Carbon> $months */
        $months = collect(range($monthsBack - 1, 0))
            ->map(fn (int $offset): Carbon => $end->copy()->subMonths($offset));

        $records = Invoice::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', Invoice::STATUS_PAID)
            ->where(function ($query) use ($months): void {
                foreach ($months as $date) {
                    $query->orWhere(function ($sub) use ($date): void {
                        $sub->where('period_year', $date->year)
                            ->where('period_month', $date->month);
                    });
                }
            })
            ->selectRaw('period_year, period_month, COALESCE(SUM(amount), 0) as sum_amount')
            ->groupBy('period_year', 'period_month')
            ->get()
            ->keyBy(fn ($row): string => sprintf('%04d-%02d', $row->period_year, $row->period_month));

        return $months->map(function (Carbon $date) use ($records): array {
            $key = sprintf('%04d-%02d', $date->year, $date->month);
            $monthName = substr(Invoice::MONTH_LABELS[$date->month] ?? (string) $date->month, 0, 3);

            return [
                'label' => "{$monthName} {$date->year}",
                'month' => $date->month,
                'year' => $date->year,
                'amount' => (float) ($records->get($key)?->sum_amount ?? 0),
            ];
        })->values()->all();
    }

    /**
     * Neutralize spreadsheet formula prefixes to prevent CSV formula injection.
     */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
