<?php

namespace App\Filament\App\Resources\Programs;

use App\Filament\App\Resources\Programs\Pages\CreateProgram;
use App\Filament\App\Resources\Programs\Pages\EditProgram;
use App\Filament\App\Resources\Programs\Pages\ListPrograms;
use App\Filament\App\Resources\Programs\Schemas\ProgramForm;
use App\Filament\App\Resources\Programs\Tables\ProgramsTable;
use App\Models\Program;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ProgramResource extends Resource
{
    protected static ?string $model = Program::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Program Belajar';

    protected static ?string $modelLabel = 'Program';

    protected static ?string $pluralModelLabel = 'Program Belajar';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return ProgramForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProgramsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPrograms::route('/'),
            'create' => CreateProgram::route('/create'),
            'edit' => EditProgram::route('/{record}/edit'),
        ];
    }
}
