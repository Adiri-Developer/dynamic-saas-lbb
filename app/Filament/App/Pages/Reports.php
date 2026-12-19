<?php

namespace App\Filament\App\Pages;

use App\Models\Invoice;
use App\Models\Tenant;
use App\Services\ReportService;
use App\Services\TenantContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Laporan';

    protected static ?string $title = 'Laporan Operasional';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.app.pages.reports';

    public int $periodMonth;

    public int $periodYear;

    public function mount(): void
    {
        $this->periodMonth = (int) now()->month;
        $this->periodYear = (int) now()->year;
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_csv')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(function (ReportService $reportService): ?StreamedResponse {
                    $tenant = $this->resolveTenant();
                    if (! $tenant) {
                        return null;
                    }

                    $csv = $reportService->exportSummaryCsv($tenant, $this->periodMonth, $this->periodYear);
                    $filename = sprintf('laporan-%s-%04d-%02d.csv', $tenant->slug, $this->periodYear, $this->periodMonth);

                    return response()->streamDownload(function () use ($csv): void {
                        echo $csv;
                    }, $filename, [
                        'Content-Type' => 'text/csv; charset=UTF-8',
                    ]);
                }),
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getMonthOptions(): array
    {
        return Invoice::MONTH_LABELS;
    }

    /**
     * @return array<int, int>
     */
    public function getYearOptions(): array
    {
        $currentYear = (int) now()->year;

        return range($currentYear - 2, $currentYear + 1);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getSummary(): ?array
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            return null;
        }

        return app(ReportService::class)->getOperationalSummary(
            $tenant,
            max(1, min(12, $this->periodMonth)),
            max(2000, min(2100, $this->periodYear)),
        );
    }

    protected function resolveTenant(): ?Tenant
    {
        return app(TenantContext::class)->get() ?? auth()->user()?->tenant;
    }
}
