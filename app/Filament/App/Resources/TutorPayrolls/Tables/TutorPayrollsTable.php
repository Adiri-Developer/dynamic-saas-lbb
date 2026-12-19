<?php

namespace App\Filament\App\Resources\TutorPayrolls\Tables;

use App\Models\Invoice;
use App\Models\TutorPayroll;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TutorPayrollsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('tutor'))
            ->columns([
                TextColumn::make('tutor.name')
                    ->label('Tutor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('period_month')
                    ->label('Periode')
                    ->formatStateUsing(fn (int $state, TutorPayroll $record): string => (Invoice::MONTH_LABELS[$state] ?? $state).' '.$record->period_year)
                    ->sortable(),
                TextColumn::make('total_sessions')
                    ->label('Total Sesi')
                    ->sortable(),
                TextColumn::make('base_amount')
                    ->label('Honor Sesi')
                    ->money('IDR', locale: 'id')
                    ->toggleable(),
                TextColumn::make('bonus')
                    ->label('Bonus')
                    ->money('IDR', locale: 'id')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deduction')
                    ->label('Potongan')
                    ->money('IDR', locale: 'id')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('total_amount')
                    ->label('Total Diterima')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        TutorPayroll::STATUS_PAID => 'success',
                        TutorPayroll::STATUS_APPROVED => 'info',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => TutorPayroll::STATUS_LABELS[$state] ?? $state)
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(TutorPayroll::STATUS_LABELS),
                SelectFilter::make('period_month')
                    ->label('Bulan')
                    ->options(Invoice::MONTH_LABELS),
                SelectFilter::make('period_year')
                    ->label('Tahun')
                    ->options(fn (): array => collect(range((int) now()->year - 1, (int) now()->year + 1))
                        ->mapWithKeys(fn (int $year): array => [$year => (string) $year])
                        ->all()),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check')
                    ->color('info')
                    ->visible(fn (TutorPayroll $record): bool => $record->status === TutorPayroll::STATUS_DRAFT)
                    ->action(function (TutorPayroll $record): void {
                        $record->approve();
                        Notification::make()
                            ->title('Gaji tutor disetujui.')
                            ->success()
                            ->send();
                    }),
                Action::make('mark_paid')
                    ->label('Bayar')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (TutorPayroll $record): bool => $record->status !== TutorPayroll::STATUS_PAID)
                    ->action(function (TutorPayroll $record): void {
                        $record->markAsPaid();
                        Notification::make()
                            ->title('Gaji tutor ditandai sudah dibayar.')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
