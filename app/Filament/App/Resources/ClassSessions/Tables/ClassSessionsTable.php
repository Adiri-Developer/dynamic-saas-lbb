<?php

namespace App\Filament\App\Resources\ClassSessions\Tables;

use App\Models\ClassSession;
use App\Models\StudentAttendance;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClassSessionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['classroom', 'tutor'])->withCount([
                'attendances',
                'attendances as present_count' => fn ($q) => $q->where('status', StudentAttendance::STATUS_PRESENT),
            ]))
            ->columns([
                TextColumn::make('session_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('classroom.name')
                    ->label('Kelas')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label('Jam')
                    ->formatStateUsing(fn ($state, ClassSession $record): string => $state
                        ? substr((string) $state, 0, 5).($record->end_time ? ' - '.substr((string) $record->end_time, 0, 5) : '')
                        : '-'),
                TextColumn::make('tutor.name')
                    ->label('Tutor')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('tutor_status')
                    ->label('Absen Tutor')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        ClassSession::TUTOR_STATUS_PRESENT => 'success',
                        ClassSession::TUTOR_STATUS_SUBSTITUTE => 'info',
                        ClassSession::TUTOR_STATUS_ABSENT, ClassSession::TUTOR_STATUS_CANCELLED => 'danger',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => ClassSession::TUTOR_STATUS_LABELS[$state] ?? $state),
                TextColumn::make('present_count')
                    ->label('Hadir / Total')
                    ->formatStateUsing(fn (int $state, ClassSession $record): string => "{$state} / {$record->attendances_count}")
                    ->badge()
                    ->color('gray'),
                TextColumn::make('status')
                    ->label('Status Sesi')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        ClassSession::STATUS_COMPLETED => 'success',
                        ClassSession::STATUS_CANCELLED => 'danger',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => ClassSession::STATUS_LABELS[$state] ?? $state),
                TextColumn::make('topic')
                    ->label('Topik')
                    ->limit(30)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('session_date', 'desc')
            ->filters([
                SelectFilter::make('classroom_id')
                    ->label('Kelas')
                    ->relationship('classroom', 'name'),
                SelectFilter::make('tutor_id')
                    ->label('Tutor')
                    ->relationship('tutor', 'name'),
                SelectFilter::make('tutor_status')
                    ->label('Kehadiran Tutor')
                    ->options(ClassSession::TUTOR_STATUS_LABELS),
                SelectFilter::make('status')
                    ->label('Status Sesi')
                    ->options(ClassSession::STATUS_LABELS),
            ])
            ->recordActions([
                Action::make('sync_students')
                    ->label('Muat Siswa')
                    ->icon('heroicon-o-user-group')
                    ->color('info')
                    ->action(function (ClassSession $record): void {
                        $added = $record->syncStudentAttendances();
                        Notification::make()
                            ->title("{$added} siswa ditambahkan ke daftar absensi.")
                            ->success()
                            ->send();
                    }),
                EditAction::make()
                    ->label('Absensi'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
