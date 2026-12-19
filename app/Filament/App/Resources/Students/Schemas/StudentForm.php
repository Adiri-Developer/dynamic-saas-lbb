<?php

namespace App\Filament\App\Resources\Students\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Lengkap Siswa')
                    ->placeholder('Contoh: Ahmad Rizky Pratama')
                    ->required()
                    ->maxLength(255),
                TextInput::make('nis')
                    ->label('NIS (Nomor Induk Siswa)')
                    ->placeholder('Dibuat otomatis bila kosong')
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),
                Select::make('gender')
                    ->label('Jenis Kelamin')
                    ->options([
                        'L' => 'Laki-laki',
                        'P' => 'Perempuan',
                    ]),
                TextInput::make('school')
                    ->label('Asal Sekolah')
                    ->placeholder('Contoh: SMAN 1 Kota')
                    ->maxLength(255),
                TextInput::make('grade')
                    ->label('Kelas / Jenjang')
                    ->placeholder('Contoh: 12 IPA, 9 SMP, 6 SD')
                    ->maxLength(50),
                TextInput::make('phone')
                    ->label('Nomor HP Siswa')
                    ->tel()
                    ->maxLength(50),
                TextInput::make('parent_name')
                    ->label('Nama Orang Tua / Wali')
                    ->maxLength(255),
                TextInput::make('parent_phone')
                    ->label('Nomor HP Orang Tua')
                    ->tel()
                    ->maxLength(50),
                Select::make('status')
                    ->label('Status Siswa')
                    ->options([
                        'active' => 'Aktif',
                        'inactive' => 'Tidak Aktif',
                        'graduated' => 'Lulus',
                    ])
                    ->default('active')
                    ->required(),
                Textarea::make('address')
                    ->label('Alamat')
                    ->rows(2)
                    ->columnSpanFull(),
                Select::make('user_id')
                    ->label('Akun Portal Siswa / Ortu')
                    ->relationship('user', 'email')
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->helperText('Tautkan akun pengguna agar siswa/ortu dapat mengakses portal.'),
            ]);
    }
}
