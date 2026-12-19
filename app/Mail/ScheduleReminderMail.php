<?php

namespace App\Mail;

use App\Models\ClassSession;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ScheduleReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly ClassSession $session,
        public readonly Tenant $tenant,
        public readonly string $recipientName,
        public readonly string $messageText,
    ) {}

    public function envelope(): Envelope
    {
        $date = $this->session->session_date?->format('d M Y') ?? '-';

        return new Envelope(
            subject: "Pengingat Jadwal Kelas {$date} - {$this->tenant->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.reminders.schedule',
        );
    }
}
