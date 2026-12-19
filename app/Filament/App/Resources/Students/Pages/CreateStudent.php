<?php

namespace App\Filament\App\Resources\Students\Pages;

use App\Filament\App\Resources\Students\StudentResource;
use App\Services\SubscriptionLimitService;
use App\Services\TenantContext;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    protected function beforeCreate(): void
    {
        $tenant = app(TenantContext::class)->get() ?? auth()->user()?->tenant;
        if ($tenant && ! app(SubscriptionLimitService::class)->canCreateStudent($tenant)) {
            Notification::make()
                ->title('Batas kuota siswa tercapai')
                ->body('Paket langganan Anda saat ini sudah mencapai batas maksimal siswa. Silakan upgrade paket.')
                ->danger()
                ->send();

            $this->halt();
        }
    }
}
