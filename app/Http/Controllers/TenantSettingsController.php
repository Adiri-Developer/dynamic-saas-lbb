<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Tenant;
use App\Services\SubscriptionLimitService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TenantSettingsController extends Controller
{
    /**
     * Show the tenant profile settings edit screen.
     */
    public function edit(TenantContext $context, SubscriptionLimitService $limitService): Response|RedirectResponse
    {
        $tenant = $context->get();

        if (! $tenant) {
            return redirect()->route('onboarding.create');
        }

        $templates = collect(Tenant::LANDING_TEMPLATES)
            ->map(fn (array $meta, string $key): array => [
                'key' => $key,
                'label' => $meta['label'],
                'description' => $meta['description'],
                'is_premium' => $meta['is_premium'],
            ])
            ->values()
            ->all();

        return Inertia::render('Tenant/Settings', [
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'domain' => $tenant->domain,
                'phone' => $tenant->phone,
                'address' => $tenant->address,
                'description' => $tenant->description,
                'logo_url' => $tenant->logo_url,
                'primary_color' => $tenant->primary_color ?? '#2563eb',
                'landing_template' => $tenant->landing_template ?? Tenant::TEMPLATE_CLASSIC,
            ],
            'templates' => $templates,
            'canUseCustomDomain' => $limitService->hasFeature($tenant, Plan::FEATURE_CUSTOM_DOMAIN),
            'canUsePremiumTemplates' => $limitService->hasFeature($tenant, Plan::FEATURE_PREMIUM_TEMPLATES),
        ]);
    }

    /**
     * Update the tenant profile, branding, custom domain, and landing template.
     */
    public function update(Request $request, TenantContext $context, SubscriptionLimitService $limitService): RedirectResponse
    {
        $tenant = $context->get();

        if (! $tenant) {
            return redirect()->route('onboarding.create');
        }

        $rawDomain = $request->input('domain');
        if (is_string($rawDomain)) {
            $normalized = Str::lower(trim($rawDomain));
            $normalized = preg_replace('#^https?://#', '', $normalized) ?? $normalized;
            $normalized = rtrim($normalized, '/');
            $request->merge(['domain' => $normalized !== '' ? $normalized : null]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'image', 'max:2048', 'mimes:jpg,jpeg,png,webp,svg'],
            'primary_color' => ['nullable', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'domain' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/',
                Rule::unique('tenants', 'domain')->ignore($tenant->id),
            ],
            'landing_template' => ['nullable', Rule::in(array_keys(Tenant::LANDING_TEMPLATES))],
        ], [
            'domain.regex' => 'Format domain tidak valid. Contoh: bimbelku.com atau belajar.bimbelku.id',
            'domain.unique' => 'Domain ini sudah digunakan oleh lembaga lain.',
        ]);

        $newDomain = $validated['domain'] ?? $tenant->domain;
        if (array_key_exists('domain', $validated)) {
            $newDomain = $validated['domain'];

            if ($newDomain !== null) {
                $centralDomains = array_map('strtolower', config('tenancy.central_domains', []));
                if (in_array($newDomain, $centralDomains, true)) {
                    return back()->withErrors(['domain' => 'Domain utama platform tidak dapat digunakan sebagai custom domain.']);
                }

                if ($newDomain !== $tenant->domain && ! $limitService->hasFeature($tenant, Plan::FEATURE_CUSTOM_DOMAIN)) {
                    return back()->withErrors(['domain' => 'Fitur Custom Domain hanya tersedia pada paket berbayar yang mendukung fitur ini.']);
                }
            }
        }

        $newTemplate = $validated['landing_template'] ?? $tenant->landing_template ?? Tenant::TEMPLATE_CLASSIC;
        $templateMeta = Tenant::LANDING_TEMPLATES[$newTemplate] ?? null;
        if ($templateMeta && $templateMeta['is_premium'] && ! $limitService->hasFeature($tenant, Plan::FEATURE_PREMIUM_TEMPLATES)) {
            return back()->withErrors(['landing_template' => 'Template premium hanya tersedia pada paket berbayar yang mendukung fitur ini.']);
        }

        if ($request->hasFile('logo')) {
            if ($tenant->logo_path && Storage::disk('public')->exists($tenant->logo_path)) {
                Storage::disk('public')->delete($tenant->logo_path);
            }
            $validated['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        $tenant->update([
            'name' => $validated['name'],
            'domain' => $newDomain,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'description' => $validated['description'] ?? null,
            'logo_path' => $validated['logo_path'] ?? $tenant->logo_path,
            'primary_color' => $validated['primary_color'] ?? $tenant->primary_color,
            'landing_template' => $newTemplate,
        ]);

        return redirect()->back()->with('status', 'Profil lembaga berhasil diperbarui.');
    }
}
