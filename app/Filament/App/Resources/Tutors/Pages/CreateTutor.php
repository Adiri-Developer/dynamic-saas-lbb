<?php

namespace App\Filament\App\Resources\Tutors\Pages;

use App\Filament\App\Resources\Tutors\TutorResource;
use App\Services\SubscriptionLimitService;
use App\Services\TenantContext;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateTutor extends CreateRecord
{
    protected static string $resource = TutorResource::class;

    protected function beforeCreate(): void
    {
        $tenant = app(TenantContext::class)->get() ?? auth()->user()?->tenant;
        if ($tenant && ! app(SubscriptionLimitService::class)->canCreateTutor($tenant)) {
            Notification::make()
                ->title('Batas kuota tutor tercapai')
                ->body('Paket langganan Anda saat ini sudah mencapai batas maksimal tutor. Silakan upgrade paket.')
                ->danger()
                ->send();

            $this->halt();
        }
    }
}
