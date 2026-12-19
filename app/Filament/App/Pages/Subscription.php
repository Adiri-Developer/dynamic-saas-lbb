<?php

namespace App\Filament\App\Pages;

use App\Models\Plan;
use App\Models\Tenant;
use App\Services\SubscriptionLimitService;
use App\Services\TenantContext;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class Subscription extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $navigationLabel = 'Paket Langganan';

    protected static ?string $title = 'Paket & Langganan Lembaga';

    protected static ?int $navigationSort = 12;

    protected string $view = 'filament.app.pages.subscription';

    /**
     * @return array<string, mixed>|null
     */
    public function getUsage(): ?array
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            return null;
        }

        return app(SubscriptionLimitService::class)->getUsage($tenant);
    }

    /**
     * @return Collection<int, Plan>
     */
    public function getPlans(): Collection
    {
        return Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function switchToFreePlan(): void
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            return;
        }

        $freePlan = Plan::query()->where('slug', 'free')->where('is_active', true)->first();
        if (! $freePlan) {
            Notification::make()->title('Paket Free tidak ditemukan.')->danger()->send();

            return;
        }

        app(SubscriptionLimitService::class)->assignPlan($tenant, $freePlan);

        Notification::make()
            ->title('Berhasil beralih ke paket Free.')
            ->success()
            ->send();
    }

    protected function resolveTenant(): ?Tenant
    {
        return app(TenantContext::class)->get() ?? auth()->user()?->tenant;
    }
}
