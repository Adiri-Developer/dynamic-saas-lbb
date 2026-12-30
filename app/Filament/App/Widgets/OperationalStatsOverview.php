<?php

namespace App\Filament\App\Widgets;

use App\Services\ReportService;
use App\Services\TenantContext;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OperationalStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $tenant = app(TenantContext::class)->get() ?? auth()->user()?->tenant;
        if (! $tenant) {
            return [];
        }

        $summary = app(ReportService::class)->getOperationalSummary(
            $tenant,
            (int) now()->month,
            (int) now()->year,
        );

        return [
            Stat::make('Siswa Aktif', number_format($summary['students']['active']))
                ->description("+{$summary['students']['new_this_month']} siswa baru bulan ini")
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),
            Stat::make('Pemasukan Bulan Ini', 'Rp '.number_format($summary['revenue']['paid'], 0, ',', '.'))
                ->description("{$summary['revenue']['collection_rate']}% dari total tagihan")
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
            Stat::make('Tunggakan SPP', 'Rp '.number_format($summary['revenue']['outstanding'], 0, ',', '.'))
                ->description("{$summary['revenue']['unpaid_count']} tagihan belum lunas")
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($summary['revenue']['outstanding'] > 0 ? 'warning' : 'success'),
            Stat::make('Kehadiran Siswa', "{$summary['attendance']['student_rate']}%")
                ->description("Tutor hadir: {$summary['attendance']['tutor_rate']}%")
                ->descriptionIcon('heroicon-m-clipboard-document-check')
                ->color('info'),
        ];
    }
}
