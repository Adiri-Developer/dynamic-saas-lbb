<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\NotificationLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class NotificationLog extends Model
{
    /** @use HasFactory<NotificationLogFactory> */
    use BelongsToTenant, HasFactory;

    public const CHANNEL_WHATSAPP = 'whatsapp';

    public const CHANNEL_EMAIL = 'email';

    public const TYPE_SCHEDULE_REMINDER = 'schedule_reminder';

    public const TYPE_INVOICE_REMINDER = 'invoice_reminder';

    public const STATUS_SENT = 'sent';

    public const STATUS_LOGGED = 'logged';

    public const STATUS_FAILED = 'failed';

    /**
     * Channel labels in Bahasa Indonesia.
     *
     * @var array<string, string>
     */
    public const CHANNEL_LABELS = [
        self::CHANNEL_WHATSAPP => 'WhatsApp',
        self::CHANNEL_EMAIL => 'Email',
    ];

    /**
     * Notification type labels in Bahasa Indonesia.
     *
     * @var array<string, string>
     */
    public const TYPE_LABELS = [
        self::TYPE_SCHEDULE_REMINDER => 'Pengingat Jadwal',
        self::TYPE_INVOICE_REMINDER => 'Pengingat Tagihan',
    ];

    /**
     * Delivery status labels in Bahasa Indonesia.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_SENT => 'Terkirim',
        self::STATUS_LOGGED => 'Dicatat (Log)',
        self::STATUS_FAILED => 'Gagal',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'channel',
        'type',
        'recipient',
        'recipient_name',
        'subject',
        'message',
        'notifiable_type',
        'notifiable_id',
        'status',
        'error_message',
        'sent_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    /**
     * Entity that triggered this notification (Invoice, ClassSession, etc.).
     *
     * @return MorphTo<Model, $this>
     */
    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }
}
