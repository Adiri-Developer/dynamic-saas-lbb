<?php

namespace App\Filament\Resources\Tenants\RelationManagers;

use App\Filament\App\Resources\Tutors\Schemas\TutorForm;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TutorsRelationManager extends RelationManager
{
    protected static string $relationship = 'tutors';

    protected static ?string $title = 'Tutor';

    public function form(Schema $schema): Schema
    {
        return TutorForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Tutor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('subjects')
                    ->label('Bidang Ajar')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('phone')
                    ->label('No. HP / WA')
                    ->placeholder('-'),
                TextColumn::make('email')
                    ->label('Email')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->label('Status Aktif')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Bergabung')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
