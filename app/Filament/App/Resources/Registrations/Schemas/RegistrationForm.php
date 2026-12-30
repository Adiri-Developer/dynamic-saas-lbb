<?php

namespace App\Filament\App\Resources\Registrations\Schemas;

use App\Models\StudentRegistration;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RegistrationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('student_name')
                    ->label('Nama Lengkap Calon Siswa')
                    ->placeholder('Contoh: Ahmad Rizky')
                    ->required()
                    ->maxLength(255),
                Select::make('program_id')
                    ->label('Pilihan Program')
                    ->relationship('program', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('status')
                    ->label('Status Pendaftaran')
                    ->options(StudentRegistration::STATUS_LABELS)
                    ->default(StudentRegistration::STATUS_NEW)
                    ->required(),
                TextInput::make('phone')
                    ->label('Nomor WhatsApp / HP Siswa')
                    ->tel()
                    ->required()
                    ->maxLength(50),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(255),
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
                    ->label('Kelas')
                    ->placeholder('Contoh: 12 SMA')
                    ->maxLength(50),
                TextInput::make('parent_name')
                    ->label('Nama Orang Tua / Wali')
                    ->maxLength(255),
                TextInput::make('parent_phone')
                    ->label('Nomor WhatsApp Orang Tua')
                    ->tel()
                    ->maxLength(50),
                Textarea::make('address')
                    ->label('Alamat')
                    ->rows(2)
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->label('Catatan Pendaftar')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }
}
