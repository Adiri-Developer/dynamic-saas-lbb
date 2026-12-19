<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\ReminderService;
use Illuminate\Console\Command;

class SendOperationalReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reminders:send
        {--type=all : Jenis pengingat: all, schedule, atau invoice}
        {--days=3 : Batas hari jatuh tempo ke depan untuk pengingat tagihan}
        {--tenant= : Slug atau ID tenant tertentu}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim pengingat jadwal kelas dan tagihan SPP via WhatsApp dan email';

    /**
     * Execute the console command.
     */
    public function handle(ReminderService $reminderService): int
    {
        $type = strtolower((string) $this->option('type'));
        if (! in_array($type, ['all', 'schedule', 'invoice'], true)) {
            $this->error("Tipe pengingat tidak valid: {$type}. Gunakan all, schedule, atau invoice.");

            return self::FAILURE;
        }

        $days = max(0, (int) $this->option('days'));
        $tenantFilter = $this->option('tenant');

        $query = Tenant::query()->where('is_active', true);
        if (! empty($tenantFilter)) {
            $query->where(function ($sub) use ($tenantFilter): void {
                $sub->where('slug', $tenantFilter);
                if (is_numeric($tenantFilter)) {
                    $sub->orWhere('id', (int) $tenantFilter);
                }
            });
        }

        $tenants = $query->get();
        if ($tenants->isEmpty()) {
            $this->warn('Tidak ada tenant aktif yang ditemukan.');

            return self::SUCCESS;
        }

        $targetDate = now()->addDay();

        foreach ($tenants as $tenant) {
            $this->line("Memproses tenant: {$tenant->name} ({$tenant->slug})");

            if ($type === 'all' || $type === 'invoice') {
                $invoiceResult = $reminderService->sendDueInvoiceReminders($tenant, $days);
                $this->info("  Tagihan -> sent: {$invoiceResult['sent']}, logged: {$invoiceResult['logged']}, failed: {$invoiceResult['failed']}, skipped: {$invoiceResult['skipped']}");
            }

            if ($type === 'all' || $type === 'schedule') {
                $scheduleResult = $reminderService->sendUpcomingSessionReminders($tenant, $targetDate);
                $this->info("  Jadwal  -> sent: {$scheduleResult['sent']}, logged: {$scheduleResult['logged']}, failed: {$scheduleResult['failed']}, skipped: {$scheduleResult['skipped']}");
            }
        }

        return self::SUCCESS;
    }
}
