<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\Tenant;
use App\Models\Tutor;
use App\Models\TutorPayroll;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TutorPayrollService
{
    /**
     * Calculate monthly tutor payrolls based on payable teaching sessions.
     *
     * Paid payrolls are preserved and never overwritten.
     */
    public function generateMonthlyPayrolls(Tenant $tenant, int $month, int $year): int
    {
        $startDate = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
        $endDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        return DB::transaction(function () use ($tenant, $month, $year, $startDate, $endDate): int {
            $tutors = Tutor::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->get()
                ->keyBy('id');

            $sessions = ClassSession::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->whereBetween('session_date', [$startDate, $endDate])
                ->whereNotNull('tutor_id')
                ->where('status', '!=', ClassSession::STATUS_CANCELLED)
                ->whereIn('tutor_status', [ClassSession::TUTOR_STATUS_PRESENT, ClassSession::TUTOR_STATUS_SUBSTITUTE])
                ->get()
                ->groupBy('tutor_id');

            $processed = 0;

            foreach ($sessions as $tutorId => $tutorSessions) {
                $tutor = $tutors->get($tutorId);
                if (! $tutor) {
                    continue;
                }

                $existing = TutorPayroll::withoutGlobalScopes()
                    ->where('tenant_id', $tenant->id)
                    ->where('tutor_id', $tutorId)
                    ->where('period_month', $month)
                    ->where('period_year', $year)
                    ->first();

                if ($existing && $existing->status === TutorPayroll::STATUS_PAID) {
                    continue;
                }

                $defaultRate = (float) $tutor->rate_per_session;
                $totalSessions = $tutorSessions->count();
                $baseAmount = $tutorSessions->sum(fn (ClassSession $session): float => $session->tutor_fee_snapshot !== null
                    ? (float) $session->tutor_fee_snapshot
                    : $defaultRate);

                if ($existing) {
                    $existing->fill([
                        'total_sessions' => $totalSessions,
                        'rate_per_session' => $defaultRate,
                        'base_amount' => $baseAmount,
                    ])->save();
                } else {
                    TutorPayroll::withoutGlobalScopes()->create([
                        'tenant_id' => $tenant->id,
                        'tutor_id' => $tutorId,
                        'period_month' => $month,
                        'period_year' => $year,
                        'total_sessions' => $totalSessions,
                        'rate_per_session' => $defaultRate,
                        'base_amount' => $baseAmount,
                        'bonus' => 0,
                        'deduction' => 0,
                        'status' => TutorPayroll::STATUS_DRAFT,
                    ]);
                }

                $processed++;
            }

            return $processed;
        });
    }
}
