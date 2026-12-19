<x-mail::message>
# Pengingat Tagihan SPP

Halo Bapak/Ibu / **{{ $invoice->student?->name ?? 'Siswa' }}**,

Berikut informasi tagihan SPP dari **{{ $tenant->name }}**:

<x-mail::panel>
- **No. Tagihan:** {{ $invoice->invoice_number }}
- **Periode:** {{ $invoice->period_label }}
- **Nominal:** Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}
- **Jatuh Tempo:** {{ $invoice->due_date?->format('d M Y') ?? '-' }}
- **Status:** {{ \App\Models\Invoice::STATUS_LABELS[$invoice->status] ?? $invoice->status }}
</x-mail::panel>

{{ $messageText }}

Terima kasih,<br>
{{ $tenant->name }}
</x-mail::message>
