<x-filament-panels::page>
    @php
        $summary = $this->getSummary();
    @endphp

    <x-filament::section>
        <div class="flex flex-wrap items-end gap-4">
            <div class="w-48">
                <label for="report-month" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                    Bulan
                </label>
                <select
                    id="report-month"
                    wire:model.live="periodMonth"
                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                >
                    @foreach ($this->getMonthOptions() as $num => $label)
                        <option value="{{ $num }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-36">
                <label for="report-year" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">
                    Tahun
                </label>
                <select
                    id="report-year"
                    wire:model.live="periodYear"
                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                >
                    @foreach ($this->getYearOptions() as $year)
                        <option value="{{ $year }}">{{ $year }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </x-filament::section>

    @if (! $summary)
        <x-filament::section>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Tenant aktif tidak ditemukan. Pastikan akun Anda terhubung dengan lembaga bimbingan belajar.
            </p>
        </x-filament::section>
    @else
        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-filament::section>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Siswa Aktif</p>
                <p class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['students']['active']) }}</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    +{{ number_format($summary['students']['new_this_month']) }} baru bulan ini · Total {{ number_format($summary['students']['total']) }}
                </p>
            </x-filament::section>

            <x-filament::section>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Pemasukan Lunas</p>
                <p class="mt-2 text-3xl font-bold text-emerald-600 dark:text-emerald-400">
                    Rp {{ number_format($summary['revenue']['paid'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ $summary['revenue']['paid_count'] }} / {{ $summary['revenue']['total_invoices'] }} tagihan ({{ $summary['revenue']['collection_rate'] }}%)
                </p>
            </x-filament::section>

            <x-filament::section>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Tunggakan SPP</p>
                <p class="mt-2 text-3xl font-bold text-amber-600 dark:text-amber-400">
                    Rp {{ number_format($summary['revenue']['outstanding'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ $summary['revenue']['unpaid_count'] }} tagihan belum lunas
                </p>
            </x-filament::section>

            <x-filament::section>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Kehadiran Siswa</p>
                <p class="mt-2 text-3xl font-bold text-blue-600 dark:text-blue-400">
                    {{ $summary['attendance']['student_rate'] }}%
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ $summary['attendance']['student_present'] }} hadir dari {{ $summary['attendance']['student_total'] }} absensi
                </p>
            </x-filament::section>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Pemasukan 6 Bulan Terakhir --}}
            <x-filament::section>
                <x-slot name="heading">Tren Pemasukan SPP (6 Bulan)</x-slot>
                @php
                    $maxRevenue = max(1, collect($summary['revenue']['trend'])->max('amount') ?? 0);
                @endphp
                <div class="space-y-3">
                    @foreach ($summary['revenue']['trend'] as $point)
                        @php
                            $barWidth = $maxRevenue > 0 ? round(($point['amount'] / $maxRevenue) * 100) : 0;
                        @endphp
                        <div>
                            <div class="mb-1 flex items-center justify-between text-sm">
                                <span class="font-medium text-gray-700 dark:text-gray-200">{{ $point['label'] }}</span>
                                <span class="text-gray-600 dark:text-gray-300">Rp {{ number_format($point['amount'], 0, ',', '.') }}</span>
                            </div>
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $barWidth }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>

            {{-- Arus Kas & Gaji Tutor --}}
            <x-filament::section>
                <x-slot name="heading">Ringkasan Keuangan & Gaji Tutor</x-slot>
                <dl class="divide-y divide-gray-100 text-sm dark:divide-gray-700">
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-gray-600 dark:text-gray-400">Total Tagihan Periode {{ $summary['period']['label'] }}</dt>
                        <dd class="font-semibold text-gray-900 dark:text-white">Rp {{ number_format($summary['revenue']['total_billed'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-gray-600 dark:text-gray-400">Pemasukan Lunas</dt>
                        <dd class="font-semibold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($summary['revenue']['paid'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-gray-600 dark:text-gray-400">Menunggu Verifikasi Bukti</dt>
                        <dd class="font-semibold text-amber-600 dark:text-amber-400">Rp {{ number_format($summary['revenue']['pending_verification'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-gray-600 dark:text-gray-400">Gaji Tutor Dibayar</dt>
                        <dd class="font-semibold text-rose-600 dark:text-rose-400">Rp {{ number_format($summary['payroll']['paid'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-gray-600 dark:text-gray-400">Gaji Tutor Belum Dibayar (Draft/Disetujui)</dt>
                        <dd class="font-semibold text-gray-700 dark:text-gray-300">Rp {{ number_format($summary['payroll']['approved'] + $summary['payroll']['draft'], 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="font-medium text-gray-900 dark:text-white">Arus Kas Bersih</dt>
                        <dd class="font-bold {{ $summary['payroll']['net_cashflow'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            Rp {{ number_format($summary['payroll']['net_cashflow'], 0, ',', '.') }}
                        </dd>
                    </div>
                </dl>
            </x-filament::section>

            {{-- Detail Kehadiran --}}
            <x-filament::section>
                <x-slot name="heading">Rekap Kehadiran Siswa & Tutor</x-slot>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Total Sesi</p>
                        <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ $summary['attendance']['sessions_total'] }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ $summary['attendance']['sessions_completed'] }} selesai · {{ $summary['attendance']['sessions_cancelled'] }} batal
                        </p>
                    </div>
                    <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Kehadiran Tutor</p>
                        <p class="mt-1 text-xl font-bold text-blue-600 dark:text-blue-400">{{ $summary['attendance']['tutor_rate'] }}%</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ $summary['attendance']['tutor_present'] }} hadir · {{ $summary['attendance']['tutor_substitute'] }} pengganti · {{ $summary['attendance']['tutor_absent'] }} alpa
                        </p>
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-4 gap-2 text-center text-xs">
                    <div class="rounded-lg bg-emerald-50 p-2 dark:bg-emerald-950/40">
                        <dt class="text-emerald-700 dark:text-emerald-300">Hadir</dt>
                        <dd class="mt-1 text-lg font-bold text-emerald-700 dark:text-emerald-300">{{ $summary['attendance']['student_present'] }}</dd>
                    </div>
                    <div class="rounded-lg bg-sky-50 p-2 dark:bg-sky-950/40">
                        <dt class="text-sky-700 dark:text-sky-300">Izin</dt>
                        <dd class="mt-1 text-lg font-bold text-sky-700 dark:text-sky-300">{{ $summary['attendance']['student_excused'] }}</dd>
                    </div>
                    <div class="rounded-lg bg-amber-50 p-2 dark:bg-amber-950/40">
                        <dt class="text-amber-700 dark:text-amber-300">Sakit</dt>
                        <dd class="mt-1 text-lg font-bold text-amber-700 dark:text-amber-300">{{ $summary['attendance']['student_sick'] }}</dd>
                    </div>
                    <div class="rounded-lg bg-rose-50 p-2 dark:bg-rose-950/40">
                        <dt class="text-rose-700 dark:text-rose-300">Alpa</dt>
                        <dd class="mt-1 text-lg font-bold text-rose-700 dark:text-rose-300">{{ $summary['attendance']['student_absent'] }}</dd>
                    </div>
                </dl>
            </x-filament::section>

            {{-- Siswa Aktif per Program --}}
            <x-filament::section>
                <x-slot name="heading">Distribusi Siswa Aktif per Program</x-slot>
                @if (empty($summary['students']['by_program']))
                    <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada data program.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-700 dark:text-gray-400">
                                <tr>
                                    <th class="py-2">Program</th>
                                    <th class="py-2 text-right">Siswa Aktif</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                @foreach ($summary['students']['by_program'] as $row)
                                    <tr>
                                        <td class="py-2 text-gray-900 dark:text-white">{{ $row['program_name'] }}</td>
                                        <td class="py-2 text-right font-semibold text-gray-900 dark:text-white">{{ number_format($row['students_count']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>
        </div>
    @endif
</x-filament-panels::page>
