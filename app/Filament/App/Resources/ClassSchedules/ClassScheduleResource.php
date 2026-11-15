<?php

namespace App\Filament\App\Resources\ClassSchedules;

use App\Filament\App\Resources\ClassSchedules\Pages\CreateClassSchedule;
use App\Filament\App\Resources\ClassSchedules\Pages\EditClassSchedule;
use App\Filament\App\Resources\ClassSchedules\Pages\ListClassSchedules;
use App\Filament\App\Resources\ClassSchedules\Schemas\ClassScheduleForm;
use App\Filament\App\Resources\ClassSchedules\Tables\ClassSchedulesTable;
use App\Models\ClassSchedule;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ClassScheduleResource extends Resource
{
    protected static ?string $model = ClassSchedule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Jadwal Kelas';

    protected static ?string $modelLabel = 'Jadwal';

    protected static ?string $pluralModelLabel = 'Jadwal Kelas';

    protected static ?string $recordTitleAttribute = 'day_of_week';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return ClassScheduleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClassSchedulesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClassSchedules::route('/'),
            'create' => CreateClassSchedule::route('/create'),
            'edit' => EditClassSchedule::route('/{record}/edit'),
        ];
    }
}
