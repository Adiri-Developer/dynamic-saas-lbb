<?php

namespace App\Filament\App\Resources\Classrooms\RelationManagers;

use App\Filament\App\Resources\ClassSchedules\Schemas\ClassScheduleForm;
use App\Models\ClassSchedule;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class SchedulesRelationManager extends RelationManager
{
    protected static string $relationship = 'schedules';

    protected static ?string $title = 'Jadwal Kelas';

    public function form(Schema $schema): Schema
    {
        return ClassScheduleForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('day_of_week')
            ->defaultSort('day_of_week')
            ->columns([
                TextColumn::make('day_of_week')
                    ->label('Hari')
                    ->formatStateUsing(fn (int $state): string => ClassSchedule::DAY_LABELS[$state] ?? '-')
                    ->badge()
                    ->color(fn (int $state): string => match ($state) {
                        6 => 'warning',
                        7 => 'danger',
                        default => 'info',
                    })
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label('Jam Mulai')
                    ->time('H:i')
                    ->sortable(),
                TextColumn::make('end_time')
                    ->label('Jam Selesai')
                    ->time('H:i'),
                TextColumn::make('tutor.name')
                    ->label('Tutor')
                    ->placeholder('Tutor kelas'),
                TextColumn::make('room')
                    ->label('Ruang')
                    ->placeholder('Ruang kelas'),
                ToggleColumn::make('is_active')
                    ->label('Aktif'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
