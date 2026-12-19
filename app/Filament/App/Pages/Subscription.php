<?php

namespace App\Filament\App\Pages;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Services\PaymentGatewayService;
use App\Services\SubscriptionLimitService;
use App\Services\TenantContext;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;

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

    /**
     * Latest subscription payment attempts for the active tenant.
     *
     * @return Collection<int, Payment>
     */
    public function getRecentPayments(): Collection
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            return new Collection;
        }

        return Payment::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('payable_type', TenantSubscription::class)
            ->latest()
            ->limit(5)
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

    public function checkoutPlan(int $planId): mixed
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            Notification::make()->title('Tenant aktif tidak ditemukan.')->danger()->send();

            return null;
        }

        $plan = Plan::query()->where('is_active', true)->find($planId);
        if (! $plan) {
            Notification::make()->title('Paket tidak ditemukan.')->danger()->send();

            return null;
        }

        if ($plan->isFree()) {
            $this->switchToFreePlan();

            return null;
        }

        try {
            $payment = app(PaymentGatewayService::class)->createSubscriptionCheckout(
                tenant: $tenant,
                plan: $plan,
                payerEmail: auth()->user()?->email,
            );
        } catch (RuntimeException $e) {
            Notification::make()
                ->title($e->getMessage())
                ->danger()
                ->send();

            return null;
        }

        if ($payment->payment_url) {
            return redirect()->away($payment->payment_url);
        }

        Notification::make()
            ->title("Tagihan langganan {$payment->external_order_id} berhasil dibuat.")
            ->success()
            ->send();

        return null;
    }

    protected function resolveTenant(): ?Tenant
    {
        return app(TenantContext::class)->get() ?? auth()->user()?->tenant;
    }
}
