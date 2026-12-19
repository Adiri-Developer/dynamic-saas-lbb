<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Student;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BillingService
{
    /**
     * Generate monthly tuition invoices for all active students in a tenant.
     *
     * Uses the student's active classroom program price when available, falling back to $defaultAmount.
     * Idempotent per (tenant_id, student_id, period_month, period_year).
     */
    public function generateMonthlyInvoices(
        Tenant $tenant,
        int $month,
        int $year,
        float $defaultAmount = 0,
        ?Carbon $dueDate = null,
    ): int {
        $resolvedDueDate = $dueDate ?? Carbon::create($year, $month, 10)->toDateString();

        return DB::transaction(function () use ($tenant, $month, $year, $defaultAmount, $resolvedDueDate): int {
            $students = Student::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('status', 'active')
                ->with(['classrooms.program' => fn ($query) => $query->withoutGlobalScopes()])
                ->get();

            $existingStudentIds = Invoice::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('period_month', $month)
                ->where('period_year', $year)
                ->pluck('student_id')
                ->all();

            $created = 0;

            foreach ($students as $student) {
                if (in_array($student->id, $existingStudentIds, true)) {
                    continue;
                }

                $program = $student->classrooms
                    ->first(fn ($classroom) => $classroom->is_active && $classroom->program !== null)
                    ?->program;

                $amount = ($program && $program->price !== null && (float) $program->price > 0)
                    ? (float) $program->price
                    : $defaultAmount;

                if ($amount <= 0) {
                    continue;
                }

                Invoice::withoutGlobalScopes()->create([
                    'tenant_id' => $tenant->id,
                    'student_id' => $student->id,
                    'program_id' => $program?->id,
                    'invoice_number' => Invoice::generateInvoiceNumber($tenant->id, $month, $year),
                    'period_month' => $month,
                    'period_year' => $year,
                    'amount' => $amount,
                    'due_date' => $resolvedDueDate,
                    'status' => Invoice::STATUS_UNPAID,
                ]);

                $created++;
            }

            return $created;
        });
    }
}
