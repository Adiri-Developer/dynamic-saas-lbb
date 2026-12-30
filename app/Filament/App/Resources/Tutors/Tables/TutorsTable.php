<?php

namespace App\Filament\App\Resources\Tutors\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TutorsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Tutor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('phone')
                    ->label('No. HP')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('subjects')
                    ->label('Mata Pelajaran')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('rate_per_session')
                    ->label('Honor / Sesi')
                    ->money('IDR', locale: 'id')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('classrooms_count')
                    ->counts('classrooms')
                    ->label('Jumlah Kelas')
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Bergabung')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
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
