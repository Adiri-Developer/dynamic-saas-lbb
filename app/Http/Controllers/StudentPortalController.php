<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\LearningMaterial;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentGrade;
use App\Models\Tenant;
use App\Services\PaymentGatewayService;
use App\Services\SubscriptionLimitService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class StudentPortalController extends Controller
{
    /**
     * Display the student / parent portal dashboard.
     */
    public function index(Request $request, SubscriptionLimitService $limitService): Response
    {
        $tenant = $this->resolveTenant($request);
        $student = $this->resolveStudent($request, $tenant);

        if (! $student || ! $tenant) {
            return Inertia::render('Portal/Student/Dashboard', [
                'student' => null,
                'classrooms' => [],
                'attendanceSummary' => ['present' => 0, 'excused' => 0, 'sick' => 0, 'absent' => 0, 'total' => 0, 'rate' => 0],
                'attendances' => [],
                'invoices' => [],
                'grades' => [],
                'averageScore' => 0,
                'materials' => [],
                'hasOnlinePayment' => false,
            ]);
        }

        $classrooms = $student->classrooms()
            ->with([
                'program:id,name',
                'tutor:id,name',
                'schedules' => fn ($query) => $query->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time'),
            ])
            ->get()
            ->map(fn ($classroom) => [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'room' => $classroom->room,
                'program_name' => $classroom->program?->name,
                'tutor_name' => $classroom->tutor?->name,
                'schedules' => $classroom->schedules->map(fn ($schedule) => [
                    'id' => $schedule->id,
                    'day_of_week' => $schedule->day_of_week,
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'room' => $schedule->room ?? $classroom->room,
                ])->values(),
            ])
            ->values();

        $attendanceRows = StudentAttendance::withoutGlobalScopes()
            ->with(['classSession.classroom:id,name', 'classSession.tutor:id,name'])
            ->where('tenant_id', $tenant->id)
            ->where('student_id', $student->id)
            ->latest('id')
            ->limit(50)
            ->get();

        $allAttendanceCounts = StudentAttendance::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('student_id', $student->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $present = (int) ($allAttendanceCounts[StudentAttendance::STATUS_PRESENT] ?? 0);
        $excused = (int) ($allAttendanceCounts[StudentAttendance::STATUS_EXCUSED] ?? 0);
        $sick = (int) ($allAttendanceCounts[StudentAttendance::STATUS_SICK] ?? 0);
        $absent = (int) ($allAttendanceCounts[StudentAttendance::STATUS_ABSENT] ?? 0);
        $totalAttendance = $present + $excused + $sick + $absent;

        $attendances = $attendanceRows->map(fn (StudentAttendance $row) => [
            'id' => $row->id,
            'status' => $row->status,
            'status_label' => StudentAttendance::STATUS_LABELS[$row->status] ?? $row->status,
            'notes' => $row->notes,
            'session_date' => $row->classSession?->session_date?->format('Y-m-d'),
            'topic' => $row->classSession?->topic,
            'classroom_name' => $row->classSession?->classroom?->name,
            'tutor_name' => $row->classSession?->tutor?->name,
        ])->values();

        $invoices = Invoice::withoutGlobalScopes()
            ->with(['program:id,name'])
            ->where('tenant_id', $tenant->id)
            ->where('student_id', $student->id)
            ->orderByDesc('period_year')
            ->orderByDesc('period_month')
            ->orderByDesc('id')
            ->get()
            ->map(function (Invoice $invoice) {
                $pendingPayment = Payment::withoutGlobalScopes()
                    ->where('tenant_id', $invoice->tenant_id)
                    ->where('payable_type', Invoice::class)
                    ->where('payable_id', $invoice->id)
                    ->where('status', Payment::STATUS_PENDING)
                    ->latest()
                    ->first();

                return [
                    'id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'program_name' => $invoice->program?->name,
                    'period_label' => $invoice->period_label,
                    'amount' => (float) $invoice->amount,
                    'due_date' => $invoice->due_date?->format('Y-m-d'),
                    'status' => $invoice->status,
                    'status_label' => Invoice::STATUS_LABELS[$invoice->status] ?? $invoice->status,
                    'has_proof' => ! empty($invoice->payment_proof_path),
                    'paid_at' => $invoice->paid_at?->format('Y-m-d'),
                    'pending_payment_url' => $pendingPayment?->payment_url,
                ];
            })
            ->values();

        $gradeModels = StudentGrade::withoutGlobalScopes()
            ->with(['classroom:id,name', 'tutor:id,name'])
            ->where('tenant_id', $tenant->id)
            ->where('student_id', $student->id)
            ->orderByDesc('assessed_at')
            ->orderByDesc('id')
            ->get();

        $averageScore = $gradeModels->isNotEmpty()
            ? round($gradeModels->avg(fn (StudentGrade $g) => (float) $g->max_score > 0 ? ((float) $g->score / (float) $g->max_score) * 100 : 0), 1)
            : 0;

        $grades = $gradeModels->map(fn (StudentGrade $grade) => [
            'id' => $grade->id,
            'subject' => $grade->subject,
            'assessment_title' => $grade->assessment_title,
            'assessment_type' => $grade->assessment_type,
            'assessment_type_label' => StudentGrade::TYPE_LABELS[$grade->assessment_type] ?? $grade->assessment_type,
            'score' => (float) $grade->score,
            'max_score' => (float) $grade->max_score,
            'assessed_at' => $grade->assessed_at?->format('Y-m-d'),
            'notes' => $grade->notes,
            'classroom_name' => $grade->classroom?->name,
            'tutor_name' => $grade->tutor?->name,
        ])->values();

        $classroomIds = $classrooms->pluck('id')->all();
        $materials = empty($classroomIds)
            ? collect()
            : LearningMaterial::withoutGlobalScopes()
                ->with(['classroom:id,name', 'tutor:id,name'])
                ->where('tenant_id', $tenant->id)
                ->whereIn('classroom_id', $classroomIds)
                ->latest()
                ->get()
                ->map(fn (LearningMaterial $material) => [
                    'id' => $material->id,
                    'title' => $material->title,
                    'description' => $material->description,
                    'classroom_name' => $material->classroom?->name,
                    'tutor_name' => $material->tutor?->name,
                    'original_filename' => $material->original_filename,
                    'download_url' => $material->file_path ? route('portal.materials.download', $material->id) : null,
                    'external_url' => $material->external_url,
                    'created_at' => $material->created_at?->format('Y-m-d'),
                ])
                ->values();

        return Inertia::render('Portal/Student/Dashboard', [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'nis' => $student->nis,
                'school' => $student->school,
                'grade' => $student->grade,
                'parent_name' => $student->parent_name,
            ],
            'classrooms' => $classrooms,
            'attendanceSummary' => [
                'present' => $present,
                'excused' => $excused,
                'sick' => $sick,
                'absent' => $absent,
                'total' => $totalAttendance,
                'rate' => $totalAttendance > 0 ? round(($present / $totalAttendance) * 100, 1) : 0,
            ],
            'attendances' => $attendances,
            'invoices' => $invoices,
            'grades' => $grades,
            'averageScore' => $averageScore,
            'materials' => $materials,
            'hasOnlinePayment' => $limitService->hasFeature($tenant, Plan::FEATURE_ONLINE_PAYMENT),
        ]);
    }

    /**
     * Allow a student / parent to upload transfer proof for their own invoice.
     */
    public function uploadProof(Request $request, int $invoice): RedirectResponse
    {
        $tenant = $this->resolveTenant($request);
        $student = $this->resolveStudent($request, $tenant);

        if (! $student || ! $tenant) {
            abort(403);
        }

        $record = Invoice::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('student_id', $student->id)
            ->findOrFail($invoice);

        if (in_array($record->status, [Invoice::STATUS_PAID, Invoice::STATUS_CANCELLED], true)) {
            return back()->with('error', 'Tagihan ini sudah lunas atau dibatalkan.');
        }

        $validated = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'payment_method' => ['nullable', 'in:transfer,qris,ewallet,cash'],
        ]);

        $path = $request->file('proof')->store('payment-proofs', 'local');
        $record->submitPaymentProof($path, $validated['payment_method'] ?? 'transfer');

        return back()->with('status', 'Bukti transfer berhasil diunggah dan menunggu verifikasi admin.');
    }

    /**
     * Initiate online payment gateway checkout for the student's own invoice.
     */
    public function payInvoice(
        Request $request,
        int $invoice,
        PaymentGatewayService $gateway,
        SubscriptionLimitService $limitService,
    ): SymfonyResponse {
        $tenant = $this->resolveTenant($request);
        $student = $this->resolveStudent($request, $tenant);

        if (! $student || ! $tenant) {
            abort(403);
        }

        if (! $limitService->hasFeature($tenant, Plan::FEATURE_ONLINE_PAYMENT)) {
            return back()->with('error', 'Pembayaran SPP online belum aktif pada paket lembaga ini.');
        }

        $record = Invoice::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('student_id', $student->id)
            ->findOrFail($invoice);

        try {
            $payment = $gateway->createInvoiceCheckout(
                invoice: $record,
                payerEmail: $request->user()?->email,
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($payment->payment_url) {
            if ($request->header('X-Inertia')) {
                return Inertia::location($payment->payment_url);
            }

            return redirect()->away($payment->payment_url);
        }

        return back()->with('status', "Transaksi {$payment->external_order_id} berhasil dibuat.");
    }

    private function resolveTenant(Request $request): ?Tenant
    {
        return app(TenantContext::class)->get() ?? $request->user()?->tenant;
    }

    private function resolveStudent(Request $request, ?Tenant $tenant): ?Student
    {
        $user = $request->user();
        if (! $user || ! $tenant) {
            return null;
        }

        return Student::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->first();
    }
}
