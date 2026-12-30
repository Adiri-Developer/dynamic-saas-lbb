<?php

namespace App\Filament\App\Resources\ClassSchedules\Schemas;

use App\Models\ClassSchedule;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ClassScheduleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('classroom_id')
                    ->label('Kelas')
                    ->relationship('classroom', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('day_of_week')
                    ->label('Hari')
                    ->options(ClassSchedule::DAY_LABELS)
                    ->required(),
                TimePicker::make('start_time')
                    ->label('Jam Mulai')
                    ->seconds(false)
                    ->required(),
                TimePicker::make('end_time')
                    ->label('Jam Selesai')
                    ->seconds(false)
                    ->required()
                    ->after('start_time'),
                Select::make('tutor_id')
                    ->label('Tutor (opsional, override tutor kelas)')
                    ->relationship('tutor', 'name')
                    ->searchable()
                    ->preload()
                    ->placeholder('Gunakan tutor dari kelas'),
                TextInput::make('room')
                    ->label('Ruang (opsional, override ruang kelas)')
                    ->placeholder('Kosongkan untuk pakai ruang kelas')
                    ->maxLength(100),
                TextInput::make('notes')
                    ->label('Catatan')
                    ->maxLength(255)
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true)
                    ->required(),
            ]);
    }
}
