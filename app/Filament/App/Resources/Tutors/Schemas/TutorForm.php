<?php

namespace App\Filament\App\Resources\Tutors\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TutorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Lengkap Tutor')
                    ->placeholder('Contoh: Budi Santoso, S.Pd.')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('Alamat Email')
                    ->email()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label('Nomor HP / WhatsApp')
                    ->tel()
                    ->maxLength(50),
                TextInput::make('subjects')
                    ->label('Mata Pelajaran / Bidang Ajar')
                    ->placeholder('Contoh: Matematika, Fisika')
                    ->maxLength(255),
                TextInput::make('rate_per_session')
                    ->label('Honor per Sesi')
                    ->numeric()
                    ->prefix('Rp')
                    ->minValue(0)
                    ->default(0),
                Toggle::make('is_active')
                    ->label('Status Aktif')
                    ->default(true)
                    ->required(),
                Select::make('user_id')
                    ->label('Akun Portal Tutor')
                    ->relationship('user', 'email')
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->helperText('Tautkan akun pengguna agar tutor dapat mengakses portal mengajar.'),
                Textarea::make('bio')
                    ->label('Profil / Bio Singkat')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
