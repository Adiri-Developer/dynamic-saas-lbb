<?php

namespace App\Filament\App\Resources\Classrooms\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ClassroomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Kelas')
                    ->placeholder('Contoh: Kelas 12 IPA A, Batch SNBT Pagi')
                    ->required()
                    ->maxLength(255),
                Select::make('program_id')
                    ->label('Program Belajar')
                    ->relationship('program', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('tutor_id')
                    ->label('Tutor / Pengajar')
                    ->relationship('tutor', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->placeholder('Contoh: 2026/2027')
                    ->maxLength(20),
                TextInput::make('room')
                    ->label('Ruang Belajar')
                    ->placeholder('Contoh: Ruang A1, Lab Komputer')
                    ->maxLength(100),
                TextInput::make('capacity')
                    ->label('Kapasitas Siswa')
                    ->numeric()
                    ->default(20)
                    ->minValue(1),
                Toggle::make('is_active')
                    ->label('Status Aktif')
                    ->default(true)
                    ->required(),
            ]);
    }
}
