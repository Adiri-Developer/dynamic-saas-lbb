<?php

namespace App\Filament\Resources\Plans;

use App\Filament\Resources\Plans\Pages\CreatePlan;
use App\Filament\Resources\Plans\Pages\EditPlan;
use App\Filament\Resources\Plans\Pages\ListPlans;
use App\Models\Plan;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Paket Langganan';

    protected static ?string $modelLabel = 'Paket';

    protected static ?string $pluralModelLabel = 'Paket Langganan';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Paket')
                    ->required()
                    ->maxLength(100),
                TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(100),
                TextInput::make('price_monthly')
                    ->label('Harga per Bulan')
                    ->numeric()
                    ->prefix('Rp')
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                TextInput::make('sort_order')
                    ->label('Urutan Tampil')
                    ->numeric()
                    ->default(0),
                TextInput::make('max_students')
                    ->label('Batas Siswa (kosong = tanpa batas)')
                    ->numeric()
                    ->minValue(1)
                    ->nullable(),
                TextInput::make('max_tutors')
                    ->label('Batas Tutor (kosong = tanpa batas)')
                    ->numeric()
                    ->minValue(1)
                    ->nullable(),
                TextInput::make('max_classrooms')
                    ->label('Batas Kelas (kosong = tanpa batas)')
                    ->numeric()
                    ->minValue(1)
                    ->nullable(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
                Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(2)
                    ->columnSpanFull(),
                CheckboxList::make('features')
                    ->label('Fitur yang Diaktifkan')
                    ->options(Plan::FEATURE_LABELS)
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Paket')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('price_monthly')
                    ->label('Harga / Bulan')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('max_students')
                    ->label('Maks. Siswa')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? 'Tanpa batas' : number_format($state)),
                TextColumn::make('max_tutors')
                    ->label('Maks. Tutor')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? 'Tanpa batas' : number_format($state)),
                TextColumn::make('max_classrooms')
                    ->label('Maks. Kelas')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? 'Tanpa batas' : number_format($state)),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlans::route('/'),
            'create' => CreatePlan::route('/create'),
            'edit' => EditPlan::route('/{record}/edit'),
        ];
    }
}
