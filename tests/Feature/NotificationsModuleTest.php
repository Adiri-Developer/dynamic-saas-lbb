<?php

namespace Tests\Feature;

use App\Mail\InvoiceReminderMail;
use App\Mail\ScheduleReminderMail;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\NotificationLog;
use App\Models\Program;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\Tutor;
use App\Models\User;
use App\Services\ReminderService;
use App\Services\TenantContext;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationsModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['slug' => 'lbb-notif', 'name' => 'LBB Bintang']);
        $this->admin = User::factory()->forTenant($this->tenant)->create();
        app(TenantContext::class)->set($this->tenant);
        Config::set('services.whatsapp.driver', 'log');
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_unauthenticated_user_cannot_access_notification_logs_page(): void
    {
        $this->get('/app/notification-logs')->assertRedirect('/app/login');
    }

    public function test_admin_can_access_notification_logs_page(): void
    {
        NotificationLog::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAs($this->admin)->get('/app/notification-logs')->assertOk();
    }

    public function test_whatsapp_service_normalizes_phone_and_handles_fonnte_success_and_failure(): void
    {
        $service = app(WhatsAppService::class);
        $this->assertSame('6281234567890', $service->normalizePhone('0812-3456-7890'));
        $this->assertSame('6281234567890', $service->normalizePhone('+62 812 3456 7890'));

        Config::set('services.whatsapp.driver', 'fonnte');
        Config::set('services.whatsapp.token', 'test-token');
        Config::set('services.whatsapp.endpoint', 'https://api.fonnte.com/send');

        Http::preventStrayRequests();
        Http::fake([
            'api.fonnte.com/send' => Http::sequence()
                ->push(['status' => true], 200)
                ->push(['error' => 'gateway error'], 500),
        ]);

        $okLog = $service->send($this->tenant, '081234567890', 'Halo', NotificationLog::TYPE_INVOICE_REMINDER);
        $this->assertSame(NotificationLog::STATUS_SENT, $okLog->status);
        $this->assertSame('6281234567890', $okLog->recipient);

        $failLog = $service->send($this->tenant, '081234567890', 'Halo', NotificationLog::TYPE_INVOICE_REMINDER);
        $this->assertSame(NotificationLog::STATUS_FAILED, $failLog->status);
        $this->assertStringContainsString('500', (string) $failLog->error_message);
    }

    public function test_invoice_reminder_mailable_renders_expected_content(): void
    {
        $student = Student::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Budi Santoso']);
        $invoice = Invoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $student->id,
            'invoice_number' => 'INV-202612-0099',
            'period_month' => 12,
            'period_year' => 2026,
            'amount' => 350000,
        ]);

        $mailable = new InvoiceReminderMail($invoice, $this->tenant, 'Mohon segera melunasi tagihan.');
        $mailable->assertSeeInHtml('Budi Santoso');
        $mailable->assertSeeInHtml('INV-202612-0099');
        $mailable->assertSeeInHtml('350.000');
        $mailable->assertSeeInText('Mohon segera melunasi tagihan.');
    }

    public function test_send_invoice_and_session_reminders_log_and_send_emails(): void
    {
        Mail::fake();

        $studentUser = User::factory()->forTenant($this->tenant)->create(['email' => 'siswa@example.com']);
        $student = Student::factory()->create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $studentUser->id,
            'name' => 'Siti Aminah',
            'parent_name' => 'Ibu Siti',
            'parent_phone' => '081299988877',
            'status' => 'active',
        ]);
        $inactiveStudent = Student::factory()->create([
            'tenant_id' => $this->tenant->id,
            'parent_phone' => '081111111111',
            'status' => 'inactive',
        ]);

        $invoice = Invoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $student->id,
            'due_date' => now()->addDays(2)->toDateString(),
            'status' => Invoice::STATUS_UNPAID,
        ]);

        $reminderService = app(ReminderService::class);
        $invoiceResult = $reminderService->sendInvoiceReminder($invoice);

        $this->assertSame(1, $invoiceResult['logged']);
        $this->assertSame(1, $invoiceResult['sent']);
        Mail::assertSent(InvoiceReminderMail::class, fn (InvoiceReminderMail $mail) => $mail->hasTo('siswa@example.com'));

        $program = Program::factory()->create(['tenant_id' => $this->tenant->id]);
        $tutor = Tutor::factory()->create([
            'tenant_id' => $this->tenant->id,
            'phone' => '081355556666',
            'email' => 'tutor@example.com',
        ]);
        $classroom = Classroom::factory()->create([
            'tenant_id' => $this->tenant->id,
            'program_id' => $program->id,
            'tutor_id' => $tutor->id,
        ]);
        $classroom->students()->attach([$student->id, $inactiveStudent->id]);

        $session = ClassSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'classroom_id' => $classroom->id,
            'tutor_id' => $tutor->id,
            'session_date' => now()->addDay()->toDateString(),
            'status' => ClassSession::STATUS_SCHEDULED,
        ]);

        $sessionResult = $reminderService->sendSessionReminder($session);

        // Tutor (WA+Email) + Active Student (WA+Email); inactive student skipped
        $this->assertSame(2, $sessionResult['logged']);
        $this->assertSame(2, $sessionResult['sent']);
        Mail::assertSent(ScheduleReminderMail::class, 2);
        $this->assertDatabaseMissing('notification_logs', [
            'recipient' => '6281111111111',
        ]);
    }

    public function test_reminders_send_command_and_tenant_isolation(): void
    {
        Mail::fake();

        $tenantB = Tenant::factory()->create(['slug' => 'lbb-notif-b']);
        $context = app(TenantContext::class);

        // Tenant A due invoice
        $studentA = Student::factory()->create([
            'tenant_id' => $this->tenant->id,
            'parent_phone' => '081200001111',
        ]);
        Invoice::factory()->create([
            'tenant_id' => $this->tenant->id,
            'student_id' => $studentA->id,
            'due_date' => now()->addDay()->toDateString(),
            'status' => Invoice::STATUS_UNPAID,
        ]);

        // Tenant B due invoice
        $context->clear();
        $studentB = Student::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Siswa B',
            'parent_phone' => '081200002222',
            'status' => 'active',
        ]);
        $invoiceB = Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'student_id' => $studentB->id,
            'invoice_number' => 'INV-202612-0001',
            'period_month' => 12,
            'period_year' => 2026,
            'amount' => 300000,
            'due_date' => now()->addDay()->toDateString(),
            'status' => Invoice::STATUS_UNPAID,
        ]);
        NotificationLog::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id,
            'channel' => NotificationLog::CHANNEL_WHATSAPP,
            'type' => NotificationLog::TYPE_INVOICE_REMINDER,
            'recipient' => '6281200002222',
            'message' => 'Tenant B secret log',
            'status' => NotificationLog::STATUS_LOGGED,
        ]);

        $this->artisan('reminders:send', ['--type' => 'invoice', '--tenant' => $this->tenant->slug])
            ->assertSuccessful();

        $context->set($this->tenant);
        $logsA = NotificationLog::all();
        $this->assertCount(1, $logsA);
        $this->assertSame('6281200001111', $logsA->first()->recipient);
        $this->assertFalse($logsA->contains('recipient', '6281200002222'));
        $this->assertDatabaseMissing('notification_logs', [
            'notifiable_id' => $invoiceB->id,
            'tenant_id' => $tenantB->id,
            'status' => NotificationLog::STATUS_SENT,
        ]);
    }
}
