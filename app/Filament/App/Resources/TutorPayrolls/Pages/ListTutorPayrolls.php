<?php

namespace App\Filament\App\Resources\TutorPayrolls\Pages;

use App\Filament\App\Resources\TutorPayrolls\TutorPayrollResource;
use App\Models\Invoice;
use App\Services\TenantContext;
use App\Services\TutorPayrollService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListTutorPayrolls extends ListRecords
{
    protected static string $resource = TutorPayrollResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate_payrolls')
                ->label('Hitung Gaji Bulanan')
                ->icon('heroicon-o-calculator')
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
                ])
                ->action(function (array $data, TutorPayrollService $payrollService): void {
                    $tenant = app(TenantContext::class)->get() ?? auth()->user()?->tenant;
                    if (! $tenant) {
                        Notification::make()
                            ->title('Tenant aktif tidak ditemukan.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $count = $payrollService->generateMonthlyPayrolls(
                        $tenant,
                        (int) $data['period_month'],
                        (int) $data['period_year'],
                    );

                    Notification::make()
                        ->title("Gaji berhasil dihitung untuk {$count} tutor.")
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
