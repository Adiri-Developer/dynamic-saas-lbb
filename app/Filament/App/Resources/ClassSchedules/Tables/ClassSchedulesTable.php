<?php

namespace App\Filament\App\Resources\ClassSchedules\Tables;

use App\Models\ClassSchedule;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ClassSchedulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('classroom.name')
                    ->label('Kelas')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('day_of_week')
                    ->label('Hari')
                    ->formatStateUsing(fn (int $state): string => ClassSchedule::DAY_LABELS[$state] ?? '-')
                    ->badge()
                    ->color(fn (int $state): string => match ($state) {
                        6 => 'warning',   // Sabtu
                        7 => 'danger',    // Minggu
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
                    ->placeholder('Tutor kelas')
                    ->searchable(),
                TextColumn::make('room')
                    ->label('Ruang')
                    ->placeholder('Ruang kelas')
                    ->toggleable(),
                ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->sortable(),
            ])
            ->defaultSort('day_of_week')
            ->filters([
                SelectFilter::make('day_of_week')
                    ->label('Hari')
                    ->options(ClassSchedule::DAY_LABELS),
                SelectFilter::make('classroom_id')
                    ->label('Kelas')
                    ->relationship('classroom', 'name'),
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
