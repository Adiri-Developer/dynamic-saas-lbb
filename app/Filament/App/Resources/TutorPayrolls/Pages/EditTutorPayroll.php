<?php

namespace App\Filament\App\Resources\TutorPayrolls\Pages;

use App\Filament\App\Resources\TutorPayrolls\TutorPayrollResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTutorPayroll extends EditRecord
{
    protected static string $resource = TutorPayrollResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
