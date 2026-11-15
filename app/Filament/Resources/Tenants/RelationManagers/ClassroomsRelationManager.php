<?php

namespace App\Filament\Resources\Tenants\RelationManagers;

use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ClassroomsRelationManager extends RelationManager
{
    protected static string $relationship = 'classrooms';

    protected static ?string $title = 'Kelas';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedBookOpen;

    public function isReadOnly(): bool
    {
        return false;
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = $ownerRecord->classrooms()->count();

        return $count > 0 ? (string) $count : null;
    }

    public function form(Schema $schema): Schema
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
                    ->options(fn (ClassroomsRelationManager $livewire): array => $livewire->getOwnerRecord()->programs()->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('tutor_id')
                    ->label('Tutor / Pengajar')
                    ->options(fn (ClassroomsRelationManager $livewire): array => $livewire->getOwnerRecord()->tutors()->where('is_active', true)->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload(),
                TextInput::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->placeholder('Contoh: 2026/2027')
                    ->maxLength(20),
                TextInput::make('room')
                    ->label('Ruang Belajar')
                    ->placeholder('Contoh: Ruang A1')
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

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Kelas')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('program.name')
                    ->label('Program')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('tutor.name')
                    ->label('Tutor')
                    ->placeholder('Belum ditentukan')
                    ->sortable(),
                TextColumn::make('room')
                    ->label('Ruangan')
                    ->placeholder('-'),
                TextColumn::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->placeholder('-'),
                TextColumn::make('capacity')
                    ->label('Kapasitas')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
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
