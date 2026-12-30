<?php

namespace App\Filament\App\Resources\ClassSessions\Schemas;

use App\Models\Classroom;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ClassSessionForm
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
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        if (! $state) {
                            return;
                        }

                        $classroom = Classroom::find($state);
                        if ($classroom?->tutor_id) {
                            $set('tutor_id', $classroom->tutor_id);
                        }
                        $set('class_schedule_id', null);
                    })
                    ->required(),
                Select::make('class_schedule_id')
                    ->label('Dari Jadwal (Opsional)')
                    ->options(function (Get $get): array {
                        $classroomId = $get('classroom_id');
                        if (! $classroomId) {
                            return [];
                        }

                        return ClassSchedule::where('classroom_id', $classroomId)
                            ->where('is_active', true)
                            ->get()
                            ->mapWithKeys(fn (ClassSchedule $schedule): array => [
                                $schedule->id => sprintf(
                                    '%s (%s - %s)',
                                    $schedule->day_label,
                                    substr((string) $schedule->start_time, 0, 5),
                                    substr((string) $schedule->end_time, 0, 5),
                                ),
                            ])
                            ->all();
                    })
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        if (! $state) {
                            return;
                        }

                        $schedule = ClassSchedule::find($state);
                        if (! $schedule) {
                            return;
                        }

                        $set('start_time', substr((string) $schedule->start_time, 0, 5));
                        $set('end_time', substr((string) $schedule->end_time, 0, 5));
                        if ($schedule->tutor_id) {
                            $set('tutor_id', $schedule->tutor_id);
                        }
                    })
                    ->placeholder('Pilih jadwal rutin (opsional)'),
                DatePicker::make('session_date')
                    ->label('Tanggal Sesi')
                    ->default(now())
                    ->required(),
                TimePicker::make('start_time')
                    ->label('Jam Mulai')
                    ->seconds(false),
                TimePicker::make('end_time')
                    ->label('Jam Selesai')
                    ->seconds(false),
                Select::make('tutor_id')
                    ->label('Tutor Mengajar')
                    ->relationship('tutor', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('tutor_status')
                    ->label('Kehadiran Tutor')
                    ->options(ClassSession::TUTOR_STATUS_LABELS)
                    ->default(ClassSession::TUTOR_STATUS_PRESENT)
                    ->required(),
                Select::make('status')
                    ->label('Status Sesi')
                    ->options(ClassSession::STATUS_LABELS)
                    ->default(ClassSession::STATUS_COMPLETED)
                    ->required(),
                TextInput::make('topic')
                    ->label('Materi / Topik Pertemuan')
                    ->maxLength(255)
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->label('Catatan Sesi')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }
}
