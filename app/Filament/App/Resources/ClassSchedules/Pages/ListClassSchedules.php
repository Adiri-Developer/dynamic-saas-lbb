<?php

namespace App\Filament\App\Resources\ClassSchedules\Pages;

use App\Filament\App\Resources\ClassSchedules\ClassScheduleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClassSchedules extends ListRecords
{
    protected static string $resource = ClassScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
