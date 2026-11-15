<?php

namespace App\Filament\Resources\Tenants\Tables;

use App\Filament\Resources\Tenants\TenantResource;
use App\Models\Tenant;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TenantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(fn (Tenant $record): string => TenantResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Lembaga')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('Subdomain')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('domain')
                    ->label('Custom Domain')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),
                ToggleColumn::make('is_active')
                    ->label('Status Aktif')
                    ->sortable(),
                TextColumn::make('tutors_count')
                    ->counts('tutors')
                    ->label('Tentor')
                    ->badge()
                    ->color('primary')
                    ->sortable(),
                TextColumn::make('classrooms_count')
                    ->counts('classrooms')
                    ->label('Kelas')
                    ->badge()
                    ->color('success')
                    ->sortable(),
                TextColumn::make('schedules_count')
                    ->counts('schedules')
                    ->label('Jadwal')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('students_count')
                    ->counts('students')
                    ->label('Siswa')
                    ->badge()
                    ->color('warning')
                    ->sortable(),
                TextColumn::make('users_count')
                    ->counts('users')
                    ->label('User')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->trueLabel('Active Only')
                    ->falseLabel('Inactive Only'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
