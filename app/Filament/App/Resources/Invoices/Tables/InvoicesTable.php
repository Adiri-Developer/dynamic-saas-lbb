<?php

namespace App\Filament\App\Resources\Invoices\Tables;

use App\Models\Invoice;
use App\Models\NotificationLog;
use App\Models\Plan;
use App\Services\PaymentGatewayService;
use App\Services\ReminderService;
use App\Services\SubscriptionLimitService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['student.user', 'program', 'tenant']))
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('No. Tagihan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.name')
                    ->label('Siswa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('period_month')
                    ->label('Periode')
                    ->formatStateUsing(fn (int $state, Invoice $record): string => (Invoice::MONTH_LABELS[$state] ?? $state).' '.$record->period_year)
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date('d M Y')
                    ->sortable(),
                IconColumn::make('payment_proof_path')
                    ->label('Bukti')
                    ->boolean()
                    ->getStateUsing(fn (Invoice $record): bool => ! empty($record->payment_proof_path))
                    ->trueIcon('heroicon-o-document-check')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('success')
                    ->falseColor('gray'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Invoice::STATUS_PAID => 'success',
                        Invoice::STATUS_PENDING_VERIFICATION => 'info',
                        Invoice::STATUS_OVERDUE, Invoice::STATUS_CANCELLED => 'danger',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => Invoice::STATUS_LABELS[$state] ?? $state)
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Invoice::STATUS_LABELS),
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
                Action::make('upload_proof')
                    ->label('Upload Bukti')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('info')
                    ->visible(fn (Invoice $record): bool => $record->status !== Invoice::STATUS_PAID && $record->status !== Invoice::STATUS_CANCELLED)
                    ->form([
                        FileUpload::make('payment_proof_path')
                            ->label('File Bukti Transfer')
                            ->disk('local')
                            ->directory('payment-proofs')
                            ->visibility('private')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
                            ->maxSize(4096)
                            ->required(),
                        Select::make('payment_method')
                            ->label('Metode Pembayaran')
                            ->options(Invoice::PAYMENT_METHOD_LABELS)
                            ->default('transfer')
                            ->required(),
                    ])
                    ->action(function (Invoice $record, array $data): void {
                        $record->submitPaymentProof($data['payment_proof_path'], $data['payment_method'] ?? 'transfer');
                        Notification::make()
                            ->title('Bukti transfer berhasil diunggah.')
                            ->success()
                            ->send();
                    }),
                Action::make('view_proof')
                    ->label('Lihat Bukti')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->visible(fn (Invoice $record): bool => ! empty($record->payment_proof_path))
                    ->url(fn (Invoice $record): string => route('invoices.proof', ['invoice' => $record->id]))
                    ->openUrlInNewTab(),
                Action::make('pay_online')
                    ->label('Bayar Online')
                    ->icon('heroicon-o-credit-card')
                    ->color('primary')
                    ->visible(fn (Invoice $record): bool => ! in_array($record->status, [Invoice::STATUS_PAID, Invoice::STATUS_CANCELLED], true))
                    ->action(function (Invoice $record, PaymentGatewayService $gateway, SubscriptionLimitService $limitService): mixed {
                        $tenant = $record->tenant;
                        if ($tenant && ! $limitService->hasFeature($tenant, Plan::FEATURE_ONLINE_PAYMENT)) {
                            Notification::make()
                                ->title('Fitur Payment Gateway SPP Online hanya tersedia di paket berbayar.')
                                ->warning()
                                ->send();

                            return null;
                        }

                        try {
                            $payment = $gateway->createInvoiceCheckout(
                                invoice: $record,
                                payerEmail: $record->student?->user?->email ?? auth()->user()?->email,
                            );
                        } catch (\RuntimeException $e) {
                            Notification::make()
                                ->title($e->getMessage())
                                ->danger()
                                ->send();

                            return null;
                        }

                        if ($payment->payment_url) {
                            return redirect()->away($payment->payment_url);
                        }

                        Notification::make()
                            ->title("Link pembayaran {$payment->external_order_id} berhasil dibuat.")
                            ->success()
                            ->send();

                        return null;
                    }),
                Action::make('mark_paid')
                    ->label('Tandai Lunas')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Invoice $record): bool => ! in_array($record->status, [Invoice::STATUS_PAID, Invoice::STATUS_CANCELLED], true))
                    ->form([
                        Select::make('payment_method')
                            ->label('Metode Pembayaran')
                            ->options(Invoice::PAYMENT_METHOD_LABELS)
                            ->default('transfer')
                            ->required(),
                    ])
                    ->action(function (Invoice $record, array $data): void {
                        $record->markAsPaid($data['payment_method'] ?? 'transfer');
                        Notification::make()
                            ->title('Tagihan ditandai Lunas.')
                            ->success()
                            ->send();
                    }),
                Action::make('send_reminder')
                    ->label('Pengingat')
                    ->icon('heroicon-o-bell-alert')
                    ->color('warning')
                    ->visible(fn (Invoice $record): bool => in_array($record->status, [Invoice::STATUS_UNPAID, Invoice::STATUS_OVERDUE, Invoice::STATUS_PENDING_VERIFICATION], true))
                    ->form([
                        CheckboxList::make('channels')
                            ->label('Kanal Pengiriman')
                            ->options(NotificationLog::CHANNEL_LABELS)
                            ->default([NotificationLog::CHANNEL_WHATSAPP, NotificationLog::CHANNEL_EMAIL])
                            ->required(),
                    ])
                    ->action(function (Invoice $record, array $data, ReminderService $reminderService): void {
                        $result = $reminderService->sendInvoiceReminder($record, $data['channels'] ?? []);
                        $processed = $result['sent'] + $result['logged'];

                        if ($result['failed'] > 0 && $processed === 0) {
                            Notification::make()
                                ->title('Gagal mengirim pengingat tagihan.')
                                ->danger()
                                ->send();

                            return;
                        }

                        if ($processed === 0) {
                            Notification::make()
                                ->title('Tidak ada kontak WhatsApp/email siswa yang tersedia.')
                                ->warning()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title("Pengingat tagihan diproses ({$processed} berhasil, {$result['failed']} gagal).")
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
