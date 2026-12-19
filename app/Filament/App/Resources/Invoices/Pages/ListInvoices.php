<?php

namespace App\Filament\App\Resources\Invoices\Pages;

use App\Filament\App\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use App\Services\BillingService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate_monthly')
                ->label('Generate Tagihan Bulanan')
                ->icon('heroicon-o-sparkles')
                ->color('info')
                ->form([
                    Select::make('period_month')
                        ->label('Bulan')
                        ->options(Invoice::MONTH_LABELS)
                        ->default((int) now()->month)
                        ->required(),
                    TextInput::make('period_year')
                        ->label('Tahun')
                        ->numeric()
                        ->default((int) now()->year)
                        ->required(),
                    TextInput::make('default_amount')
                        ->label('Nominal Default (jika siswa belum terikat harga program)')
                        ->numeric()
                        ->prefix('Rp')
                        ->minValue(0)
                        ->default(0),
                    DatePicker::make('due_date')
                        ->label('Jatuh Tempo')
                        ->default(now()->day(10)->isPast() ? now()->endOfMonth() : now()->day(10))
                        ->required(),
                ])
                ->action(function (array $data, BillingService $billingService): void {
                    $tenant = app(TenantContext::class)->get() ?? auth()->user()?->tenant;
                    if (! $tenant) {
                        Notification::make()
                            ->title('Tenant aktif tidak ditemukan.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $count = $billingService->generateMonthlyInvoices(
                        $tenant,
                        (int) $data['period_month'],
                        (int) $data['period_year'],
                        (float) ($data['default_amount'] ?? 0),
                        Carbon::parse($data['due_date']),
                    );

                    Notification::make()
                        ->title("{$count} tagihan baru berhasil dibuat.")
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
