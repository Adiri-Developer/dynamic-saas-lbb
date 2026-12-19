<?php

namespace App\Filament\App\Resources\ClassSessions\Pages;

use App\Filament\App\Resources\ClassSessions\ClassSessionResource;
use App\Models\ClassSession;
use Filament\Resources\Pages\CreateRecord;

class CreateClassSession extends CreateRecord
{
    protected static string $resource = ClassSessionResource::class;

    protected function afterCreate(): void
    {
        /** @var ClassSession $session */
        $session = $this->getRecord();
        $session->syncStudentAttendances();
    }
}
