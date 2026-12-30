<?php

namespace App\Filament\App\Resources\ClassSessions;

use App\Filament\App\Resources\ClassSessions\Pages\CreateClassSession;
use App\Filament\App\Resources\ClassSessions\Pages\EditClassSession;
use App\Filament\App\Resources\ClassSessions\Pages\ListClassSessions;
use App\Filament\App\Resources\ClassSessions\RelationManagers\AttendancesRelationManager;
use App\Filament\App\Resources\ClassSessions\Schemas\ClassSessionForm;
use App\Filament\App\Resources\ClassSessions\Tables\ClassSessionsTable;
use App\Models\ClassSession;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ClassSessionResource extends Resource
{
    protected static ?string $model = ClassSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'Absensi & Sesi';

    protected static ?string $modelLabel = 'Sesi Pertemuan';

    protected static ?string $pluralModelLabel = 'Absensi & Sesi';

    protected static ?string $recordTitleAttribute = 'topic';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return ClassSessionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClassSessionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            AttendancesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClassSessions::route('/'),
            'create' => CreateClassSession::route('/create'),
            'edit' => EditClassSession::route('/{record}/edit'),
        ];
    }
}
