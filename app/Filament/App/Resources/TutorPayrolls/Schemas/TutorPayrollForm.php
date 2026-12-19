<?php

namespace App\Filament\App\Resources\TutorPayrolls\Schemas;

use App\Models\Invoice;
use App\Models\TutorPayroll;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TutorPayrollForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tutor_id')
                    ->label('Tutor')
                    ->relationship('tutor', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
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
                TextInput::make('total_sessions')
                    ->label('Jumlah Sesi Diajar')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                TextInput::make('rate_per_session')
                    ->label('Honor per Sesi')
                    ->numeric()
                    ->prefix('Rp')
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                TextInput::make('base_amount')
                    ->label('Gaji Pokok (dari Sesi)')
                    ->numeric()
                    ->prefix('Rp')
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                TextInput::make('bonus')
                    ->label('Bonus')
                    ->numeric()
                    ->prefix('Rp')
                    ->minValue(0)
                    ->default(0),
                TextInput::make('deduction')
                    ->label('Potongan')
                    ->numeric()
                    ->prefix('Rp')
                    ->minValue(0)
                    ->default(0),
                Select::make('status')
                    ->label('Status')
                    ->options(TutorPayroll::STATUS_LABELS)
                    ->default(TutorPayroll::STATUS_DRAFT)
                    ->required(),
                DateTimePicker::make('paid_at')
                    ->label('Tanggal Dibayar'),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }
}
