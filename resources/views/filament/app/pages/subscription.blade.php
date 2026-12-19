<x-filament-panels::page>
    @php
        $usage = $this->getUsage();
        $plans = $this->getPlans();
        $currentPlan = $usage['plan'] ?? null;
    @endphp

    @if (! $usage)
        <x-filament::section>
            <p class="text-sm text-gray-600 dark:text-gray-400">Tenant aktif tidak ditemukan.</p>
        </x-filament::section>
    @else
        <x-filament::section>
            <x-slot name="heading">
                Paket Aktif: {{ $currentPlan?->name ?? 'Tanpa Batas (Default)' }}
            </x-slot>
            <x-slot name="description">
                @if ($usage['subscription']?->ends_at)
                    Berlaku hingga {{ $usage['subscription']->ends_at->format('d M Y') }}
                @elseif ($currentPlan?->isFree())
                    Paket gratis selamanya
                @else
                    Status aktif
                @endif
            </x-slot>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                @foreach (['students' => 'Siswa', 'tutors' => 'Tutor', 'classrooms' => 'Kelas'] as $key => $label)
                    @php
                        $item = $usage[$key];
                        $percent = $item['limit'] ? min(100, (int) round(($item['used'] / max(1, $item['limit'])) * 100)) : 0;
                    @endphp
                    <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium text-gray-700 dark:text-gray-200">{{ $label }}</span>
                            <span class="font-semibold text-gray-900 dark:text-white">
                                {{ $item['used'] }} / {{ $item['limit'] ?? '∞' }}
                            </span>
                        </div>
                        @if ($item['limit'] !== null)
                            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                <div class="h-full rounded-full {{ $percent >= 90 ? 'bg-rose-500' : 'bg-primary-600' }}" style="width: {{ $percent }}%"></div>
                            </div>
                        @else
                            <p class="mt-2 text-xs text-emerald-600 dark:text-emerald-400">Tanpa batas</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            @foreach ($plans as $plan)
                @php
                    $isCurrent = $currentPlan && $currentPlan->id === $plan->id;
                @endphp
                <x-filament::section>
                    <div class="flex h-full flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-bold text-gray-900 dark:text-white">{{ $plan->name }}</h3>
                                @if ($isCurrent)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                                        Aktif
                                    </span>
                                @endif
                            </div>

                            <p class="mt-2 text-2xl font-extrabold text-gray-900 dark:text-white">
                                {{ $plan->isFree() ? 'Gratis' : 'Rp '.number_format((float) $plan->price_monthly, 0, ',', '.') }}
                                @if (! $plan->isFree())
                                    <span class="text-xs font-normal text-gray-500">/ bulan</span>
                                @endif
                            </p>

                            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">{{ $plan->description }}</p>

                            <ul class="mt-4 space-y-2 text-sm text-gray-700 dark:text-gray-300">
                                <li>• Maks. {{ $plan->max_students ?? '∞' }} siswa</li>
                                <li>• Maks. {{ $plan->max_tutors ?? '∞' }} tutor</li>
                                <li>• Maks. {{ $plan->max_classrooms ?? '∞' }} kelas</li>
                                @foreach (\App\Models\Plan::FEATURE_LABELS as $featureKey => $featureLabel)
                                    <li class="{{ $plan->hasFeature($featureKey) ? 'text-emerald-700 dark:text-emerald-400' : 'text-gray-400 line-through' }}">
                                        {{ $plan->hasFeature($featureKey) ? '✓' : '×' }} {{ $featureLabel }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="pt-2">
                            @if ($isCurrent)
                                <p class="text-center text-xs font-medium text-gray-500 dark:text-gray-400">Paket saat ini</p>
                            @elseif ($plan->isFree())
                                <x-filament::button wire:click="switchToFreePlan" color="gray" class="w-full">
                                    Pilih Paket Free
                                </x-filament::button>
                            @elseif (method_exists($this, 'checkoutPlan'))
                                <x-filament::button wire:click="checkoutPlan({{ $plan->id }})" class="w-full">
                                    Upgrade ke {{ $plan->name }}
                                </x-filament::button>
                            @endif
                        </div>
                    </div>
                </x-filament::section>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
