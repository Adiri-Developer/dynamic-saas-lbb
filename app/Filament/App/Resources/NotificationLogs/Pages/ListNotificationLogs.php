<?php

namespace App\Filament\App\Resources\NotificationLogs\Pages;

use App\Filament\App\Resources\NotificationLogs\NotificationLogResource;
use Filament\Resources\Pages\ListRecords;

class ListNotificationLogs extends ListRecords
{
    protected static string $resource = NotificationLogResource::class;
}
