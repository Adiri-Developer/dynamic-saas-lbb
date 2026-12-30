<x-mail::message>
# Pengingat Jadwal Kelas

Halo **{{ $recipientName }}**,

Berikut pengingat jadwal belajar dari **{{ $tenant->name }}**:

<x-mail::panel>
- **Kelas:** {{ $session->classroom?->name ?? '-' }}
- **Tanggal:** {{ $session->session_date?->format('d M Y') ?? '-' }}
- **Jam:** {{ $session->start_time ? substr((string) $session->start_time, 0, 5) : '-' }} {{ $session->end_time ? '- '.substr((string) $session->end_time, 0, 5) : '' }}
- **Tutor:** {{ $session->tutor?->name ?? '-' }}
</x-mail::panel>

{{ $messageText }}

Terima kasih,<br>
{{ $tenant->name }}
</x-mail::message>
