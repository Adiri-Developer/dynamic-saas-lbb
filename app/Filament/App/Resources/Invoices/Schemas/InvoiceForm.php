<?php

namespace App\Filament\App\Resources\Invoices\Schemas;

use App\Models\Invoice;
use App\Models\Program;
use App\Services\TenantContext;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('invoice_number')
                    ->label('Nomor Tagihan')
                    ->default(function (): string {
                        $tenantId = app(TenantContext::class)->id() ?? auth()->user()?->tenant_id ?? 0;

                        return Invoice::generateInvoiceNumber((int) $tenantId, (int) now()->month, (int) now()->year);
                    })
                    ->required()
                    ->maxLength(50),
                Select::make('student_id')
                    ->label('Siswa')
                    ->relationship('student', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('program_id')
                    ->label('Program (Opsional)')
                    ->relationship('program', 'name')
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        if (! $state) {
                            return;
                        }

                        $price = Program::whereKey($state)->value('price');
                        if ($price !== null) {
                            $set('amount', $price);
                        }
                    }),
                Select::make('period_month')
                    ->label('Bulan')
                    ->options(Invoice::MONTH_LABELS)
                    ->default((int) now()->month)
                    ->required(),
                TextInput::make('period_year')
                    ->label('Tahun')
                    ->numeric()
                    ->minValue(2020)
                    ->maxValue(2100)
                    ->default((int) now()->year)
                    ->required(),
                TextInput::make('amount')
                    ->label('Nominal Tagihan')
                    ->numeric()
                    ->prefix('Rp')
                    ->minValue(0)
                    ->required(),
                DatePicker::make('due_date')
                    ->label('Jatuh Tempo')
                    ->default(now()->day(10)->isPast() ? now()->endOfMonth() : now()->day(10))
                    ->required(),
                Select::make('status')
                    ->label('Status Pembayaran')
                    ->options(Invoice::STATUS_LABELS)
                    ->default(Invoice::STATUS_UNPAID)
                    ->required(),
                Select::make('payment_method')
                    ->label('Metode Pembayaran')
                    ->options(Invoice::PAYMENT_METHOD_LABELS)
                    ->placeholder('Pilih metode'),
                DateTimePicker::make('paid_at')
                    ->label('Tanggal Lunas'),
                FileUpload::make('payment_proof_path')
                    ->label('Bukti Transfer (JPG/PNG/WebP/PDF)')
                    ->disk('local')
                    ->directory('payment-proofs')
                    ->visibility('private')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
                    ->maxSize(4096)
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }
}
