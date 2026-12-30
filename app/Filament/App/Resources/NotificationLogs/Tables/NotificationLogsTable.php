<?php

namespace App\Filament\App\Resources\NotificationLogs\Tables;

use App\Models\NotificationLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class NotificationLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('channel')
                    ->label('Kanal')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        NotificationLog::CHANNEL_WHATSAPP => 'success',
                        default => 'info',
                    })
                    ->formatStateUsing(fn (string $state): string => NotificationLog::CHANNEL_LABELS[$state] ?? $state),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->formatStateUsing(fn (string $state): string => NotificationLog::TYPE_LABELS[$state] ?? $state)
                    ->sortable(),
                TextColumn::make('recipient_name')
                    ->label('Nama Penerima')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('recipient')
                    ->label('Tujuan')
                    ->searchable(),
                TextColumn::make('message')
                    ->label('Pesan')
                    ->limit(50)
                    ->tooltip(fn (NotificationLog $record): string => $record->message),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        NotificationLog::STATUS_SENT => 'success',
                        NotificationLog::STATUS_LOGGED => 'info',
                        default => 'danger',
                    })
                    ->formatStateUsing(fn (string $state): string => NotificationLog::STATUS_LABELS[$state] ?? $state),
                TextColumn::make('error_message')
                    ->label('Catatan Error')
                    ->limit(40)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('channel')
                    ->label('Kanal')
                    ->options(NotificationLog::CHANNEL_LABELS),
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(NotificationLog::TYPE_LABELS),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(NotificationLog::STATUS_LABELS),
            ]);
    }
}
