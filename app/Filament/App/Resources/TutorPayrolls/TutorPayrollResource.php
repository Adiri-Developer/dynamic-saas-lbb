<?php

namespace App\Filament\App\Resources\TutorPayrolls;

use App\Filament\App\Resources\TutorPayrolls\Pages\CreateTutorPayroll;
use App\Filament\App\Resources\TutorPayrolls\Pages\EditTutorPayroll;
use App\Filament\App\Resources\TutorPayrolls\Pages\ListTutorPayrolls;
use App\Filament\App\Resources\TutorPayrolls\Schemas\TutorPayrollForm;
use App\Filament\App\Resources\TutorPayrolls\Tables\TutorPayrollsTable;
use App\Models\TutorPayroll;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TutorPayrollResource extends Resource
{
    protected static ?string $model = TutorPayroll::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?string $navigationLabel = 'Gaji Tutor';

    protected static ?string $modelLabel = 'Slip Gaji Tutor';

    protected static ?string $pluralModelLabel = 'Gaji Tutor';

    protected static ?int $navigationSort = 9;

    public static function form(Schema $schema): Schema
    {
        return TutorPayrollForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TutorPayrollsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTutorPayrolls::route('/'),
            'create' => CreateTutorPayroll::route('/create'),
            'edit' => EditTutorPayroll::route('/{record}/edit'),
        ];
    }
}
