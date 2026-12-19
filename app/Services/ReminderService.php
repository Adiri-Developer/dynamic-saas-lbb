<?php

namespace App\Services;

use App\Mail\InvoiceReminderMail;
use App\Mail\ScheduleReminderMail;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\NotificationLog;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ReminderService
{
    public function __construct(
        public WhatsAppService $whatsAppService,
    ) {}

    /**
     * Send invoice reminder to student/parent via selected channels.
     *
     * @param  array<int, string>  $channels
     * @return array{sent: int, logged: int, failed: int, skipped: int}
     */
    public function sendInvoiceReminder(Invoice $invoice, array $channels = [NotificationLog::CHANNEL_WHATSAPP, NotificationLog::CHANNEL_EMAIL]): array
    {
        $result = ['sent' => 0, 'logged' => 0, 'failed' => 0, 'skipped' => 0];

        $invoice->loadMissing(['student.user', 'tenant']);
        $tenant = $invoice->tenant ?? Tenant::find($invoice->tenant_id);
        $student = $invoice->student;

        if (! $tenant || ! $student) {
            $result['skipped']++;

            return $result;
        }

        $dueDate = $invoice->due_date?->format('d M Y') ?? '-';
        $amount = number_format((float) $invoice->amount, 0, ',', '.');
        $subject = "Pengingat Tagihan SPP {$invoice->period_label} - {$tenant->name}";
        $message = "Halo Bapak/Ibu {$student->parent_name}, ini pengingat tagihan SPP {$tenant->name} untuk {$student->name} "
            ."({$invoice->invoice_number}, periode {$invoice->period_label}) sebesar Rp {$amount}. "
            ."Jatuh tempo: {$dueDate}. Abaikan pesan ini jika sudah melakukan pembayaran.";

        $hasAttempt = false;

        if (in_array(NotificationLog::CHANNEL_WHATSAPP, $channels, true)) {
            $phone = $student->parent_phone ?: $student->phone;
            if (! empty($phone)) {
                $hasAttempt = true;
                $log = $this->whatsAppService->send(
                    tenant: $tenant,
                    phone: (string) $phone,
                    message: $message,
                    type: NotificationLog::TYPE_INVOICE_REMINDER,
                    notifiable: $invoice,
                    recipientName: $student->parent_name ?: $student->name,
                    subject: $subject,
                );
                $this->incrementResult($result, $log->status);
            }
        }

        if (in_array(NotificationLog::CHANNEL_EMAIL, $channels, true)) {
            $email = $student->user?->email;
            if (! empty($email)) {
                $hasAttempt = true;
                $log = $this->sendEmailWithLog(
                    tenant: $tenant,
                    email: (string) $email,
                    recipientName: $student->name,
                    subject: $subject,
                    message: $message,
                    type: NotificationLog::TYPE_INVOICE_REMINDER,
                    notifiable: $invoice,
                    mailable: new InvoiceReminderMail($invoice, $tenant, $message),
                );
                $this->incrementResult($result, $log->status);
            }
        }

        if (! $hasAttempt) {
            $result['skipped']++;
        }

        return $result;
    }

    /**
     * Send class session reminder to assigned tutor and active enrolled students.
     *
     * @param  array<int, string>  $channels
     * @return array{sent: int, logged: int, failed: int, skipped: int}
     */
    public function sendSessionReminder(ClassSession $session, array $channels = [NotificationLog::CHANNEL_WHATSAPP, NotificationLog::CHANNEL_EMAIL]): array
    {
        $result = ['sent' => 0, 'logged' => 0, 'failed' => 0, 'skipped' => 0];

        $session->loadMissing(['tenant', 'classroom.students.user', 'tutor']);
        $tenant = $session->tenant ?? Tenant::find($session->tenant_id);

        if (! $tenant) {
            $result['skipped']++;

            return $result;
        }

        $date = $session->session_date?->format('d M Y') ?? '-';
        $startTime = $session->start_time ? substr((string) $session->start_time, 0, 5) : '-';
        $endTime = $session->end_time ? ' - '.substr((string) $session->end_time, 0, 5) : '';
        $classroomName = $session->classroom?->name ?? 'Kelas';
        $subject = "Pengingat Jadwal Kelas {$date} - {$tenant->name}";

        // Remind tutor
        if ($session->tutor) {
            $tutorMessage = "Halo {$session->tutor->name}, pengingat jadwal mengajar kelas {$classroomName} pada {$date} pukul {$startTime}{$endTime}.";
            $this->dispatchScheduleReminderToRecipient(
                $result,
                $channels,
                $tenant,
                $session,
                $session->tutor->name,
                $session->tutor->phone,
                $session->tutor->email,
                $subject,
                $tutorMessage,
            );
        }

        // Remind enrolled active students
        $students = $session->classroom?->students?->where('status', 'active') ?? collect();
        foreach ($students as $student) {
            $phone = $student->parent_phone ?: $student->phone;
            $email = $student->user?->email;
            $studentMessage = "Halo {$student->name}, pengingat jadwal kelas {$classroomName} di {$tenant->name} pada {$date} pukul {$startTime}{$endTime}.";

            $this->dispatchScheduleReminderToRecipient(
                $result,
                $channels,
                $tenant,
                $session,
                $student->name,
                $phone,
                $email,
                $subject,
                $studentMessage,
            );
        }

        return $result;
    }

    /**
     * Send reminders for unpaid/overdue invoices due within the next N days.
     *
     * @param  array<int, string>  $channels
     * @return array{sent: int, logged: int, failed: int, skipped: int}
     */
    public function sendDueInvoiceReminders(Tenant $tenant, int $daysAhead = 3, array $channels = [NotificationLog::CHANNEL_WHATSAPP, NotificationLog::CHANNEL_EMAIL]): array
    {
        $totals = ['sent' => 0, 'logged' => 0, 'failed' => 0, 'skipped' => 0];
        $cutoff = now()->addDays(max(0, $daysAhead))->toDateString();

        $invoices = Invoice::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_OVERDUE])
            ->whereDate('due_date', '<=', $cutoff)
            ->with(['student.user', 'tenant'])
            ->get();

        foreach ($invoices as $invoice) {
            $res = $this->sendInvoiceReminder($invoice, $channels);
            foreach ($totals as $key => $value) {
                $totals[$key] += $res[$key];
            }
        }

        return $totals;
    }

    /**
     * Send reminders for all scheduled class sessions on a target date.
     *
     * @param  array<int, string>  $channels
     * @return array{sent: int, logged: int, failed: int, skipped: int}
     */
    public function sendUpcomingSessionReminders(Tenant $tenant, Carbon $targetDate, array $channels = [NotificationLog::CHANNEL_WHATSAPP, NotificationLog::CHANNEL_EMAIL]): array
    {
        $totals = ['sent' => 0, 'logged' => 0, 'failed' => 0, 'skipped' => 0];

        $sessions = ClassSession::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereDate('session_date', $targetDate->toDateString())
            ->where('status', ClassSession::STATUS_SCHEDULED)
            ->with(['tenant', 'classroom.students.user', 'tutor'])
            ->get();

        foreach ($sessions as $session) {
            $res = $this->sendSessionReminder($session, $channels);
            foreach ($totals as $key => $value) {
                $totals[$key] += $res[$key];
            }
        }

        return $totals;
    }

    /**
     * @param  array{sent: int, logged: int, failed: int, skipped: int}  $result
     * @param  array<int, string>  $channels
     */
    private function dispatchScheduleReminderToRecipient(
        array &$result,
        array $channels,
        Tenant $tenant,
        ClassSession $session,
        string $name,
        ?string $phone,
        ?string $email,
        string $subject,
        string $message,
    ): void {
        $hasAttempt = false;

        if (in_array(NotificationLog::CHANNEL_WHATSAPP, $channels, true) && ! empty($phone)) {
            $hasAttempt = true;
            $log = $this->whatsAppService->send(
                tenant: $tenant,
                phone: $phone,
                message: $message,
                type: NotificationLog::TYPE_SCHEDULE_REMINDER,
                notifiable: $session,
                recipientName: $name,
                subject: $subject,
            );
            $this->incrementResult($result, $log->status);
        }

        if (in_array(NotificationLog::CHANNEL_EMAIL, $channels, true) && ! empty($email)) {
            $hasAttempt = true;
            $log = $this->sendEmailWithLog(
                tenant: $tenant,
                email: $email,
                recipientName: $name,
                subject: $subject,
                message: $message,
                type: NotificationLog::TYPE_SCHEDULE_REMINDER,
                notifiable: $session,
                mailable: new ScheduleReminderMail($session, $tenant, $name, $message),
            );
            $this->incrementResult($result, $log->status);
        }

        if (! $hasAttempt) {
            $result['skipped']++;
        }
    }

    private function sendEmailWithLog(
        Tenant $tenant,
        string $email,
        string $recipientName,
        string $subject,
        string $message,
        string $type,
        object $notifiable,
        object $mailable,
    ): NotificationLog {
        try {
            Mail::to($email)->send($mailable);

            return NotificationLog::withoutGlobalScopes()->create([
                'tenant_id' => $tenant->id,
                'channel' => NotificationLog::CHANNEL_EMAIL,
                'type' => $type,
                'recipient' => $email,
                'recipient_name' => $recipientName,
                'subject' => $subject,
                'message' => $message,
                'notifiable_type' => $notifiable->getMorphClass(),
                'notifiable_id' => $notifiable->getKey(),
                'status' => NotificationLog::STATUS_SENT,
                'sent_at' => now(),
            ]);
        } catch (Throwable $exception) {
            return NotificationLog::withoutGlobalScopes()->create([
                'tenant_id' => $tenant->id,
                'channel' => NotificationLog::CHANNEL_EMAIL,
                'type' => $type,
                'recipient' => $email,
                'recipient_name' => $recipientName,
                'subject' => $subject,
                'message' => $message,
                'notifiable_type' => $notifiable->getMorphClass(),
                'notifiable_id' => $notifiable->getKey(),
                'status' => NotificationLog::STATUS_FAILED,
                'error_message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param  array{sent: int, logged: int, failed: int, skipped: int}  $result
     */
    private function incrementResult(array &$result, string $status): void
    {
        if (array_key_exists($status, $result)) {
            $result[$status]++;
        }
    }
}
