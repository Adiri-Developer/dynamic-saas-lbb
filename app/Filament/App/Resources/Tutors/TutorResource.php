<?php

namespace App\Filament\App\Resources\Tutors;

use App\Filament\App\Resources\Tutors\Pages\CreateTutor;
use App\Filament\App\Resources\Tutors\Pages\EditTutor;
use App\Filament\App\Resources\Tutors\Pages\ListTutors;
use App\Filament\App\Resources\Tutors\Schemas\TutorForm;
use App\Filament\App\Resources\Tutors\Tables\TutorsTable;
use App\Models\Tutor;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TutorResource extends Resource
{
    protected static ?string $model = Tutor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'Tutor';

    protected static ?string $modelLabel = 'Tutor';

    protected static ?string $pluralModelLabel = 'Data Tutor';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return TutorForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TutorsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTutors::route('/'),
            'create' => CreateTutor::route('/create'),
            'edit' => EditTutor::route('/{record}/edit'),
        ];
    }
}
