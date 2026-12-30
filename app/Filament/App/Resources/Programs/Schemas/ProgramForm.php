<?php

namespace App\Filament\App\Resources\Programs\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProgramForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Program Belajar')
                    ->placeholder('Contoh: Super Intensif SNBT 2026')
                    ->required()
                    ->maxLength(255),
                TextInput::make('slug')
                    ->label('Slug / URL')
                    ->placeholder('Dibuat otomatis bila kosong')
                    ->maxLength(255),
                Select::make('level')
                    ->label('Tingkat / Jenjang')
                    ->options([
                        'SD' => 'Sekolah Dasar (SD)',
                        'SMP' => 'Sekolah Menengah Pertama (SMP)',
                        'SMA' => 'Sekolah Menengah Atas (SMA)',
                        'UTBK' => 'Persiapan SNBT / UTBK',
                        'Kedinasan' => 'Sekolah Kedinasan / Akpol / Akmil',
                        'Umum' => 'Umum / Bahasa',
                    ])
                    ->searchable()
                    ->preload(),
                TextInput::make('price')
                    ->label('Biaya Program (Rp)')
                    ->numeric()
                    ->prefix('Rp')
                    ->placeholder('0'),
                Toggle::make('is_active')
                    ->label('Status Aktif')
                    ->default(true)
                    ->required(),
                Textarea::make('description')
                    ->label('Deskripsi Program')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
