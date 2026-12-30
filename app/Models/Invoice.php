<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use BelongsToTenant, HasFactory;

    public const STATUS_UNPAID = 'unpaid';

    public const STATUS_PENDING_VERIFICATION = 'pending_verification';

    public const STATUS_PAID = 'paid';

    public const STATUS_OVERDUE = 'overdue';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Invoice status labels in Bahasa Indonesia.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_UNPAID => 'Belum Lunas',
        self::STATUS_PENDING_VERIFICATION => 'Menunggu Verifikasi',
        self::STATUS_PAID => 'Lunas',
        self::STATUS_OVERDUE => 'Jatuh Tempo',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    /**
     * Payment method labels in Bahasa Indonesia.
     *
     * @var array<string, string>
     */
    public const PAYMENT_METHOD_LABELS = [
        'transfer' => 'Transfer Bank',
        'cash' => 'Tunai',
        'qris' => 'QRIS',
        'ewallet' => 'E-Wallet',
    ];

    /**
     * Month names in Bahasa Indonesia.
     *
     * @var array<int, string>
     */
    public const MONTH_LABELS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'student_id',
        'program_id',
        'invoice_number',
        'period_month',
        'period_year',
        'amount',
        'due_date',
        'status',
        'payment_method',
        'payment_proof_path',
        'paid_at',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_month' => 'integer',
            'period_year' => 'integer',
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Student billed by this invoice.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Optional program associated with this invoice.
     *
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * Online payment attempts associated with this invoice.
     *
     * @return MorphMany<Payment, $this>
     */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /**
     * Human-readable billing period (e.g., "Desember 2026").
     */
    public function getPeriodLabelAttribute(): string
    {
        $month = self::MONTH_LABELS[$this->period_month] ?? (string) $this->period_month;

        return "{$month} {$this->period_year}";
    }

    /**
     * Generate a unique invoice number for a tenant and billing period.
     */
    public static function generateInvoiceNumber(int $tenantId, int $month, int $year): string
    {
        $prefix = sprintf('INV-%04d%02d-', $year, $month);

        $latest = self::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('invoice_number', 'like', "{$prefix}%")
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $sequence = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Mark this invoice as paid.
     */
    public function markAsPaid(?string $paymentMethod = null): void
    {
        $this->forceFill([
            'status' => self::STATUS_PAID,
            'payment_method' => $paymentMethod ?? $this->payment_method ?? 'transfer',
            'paid_at' => $this->paid_at ?? now(),
        ])->save();
    }

    /**
     * Attach a payment proof path and mark as pending verification when still unpaid.
     */
    public function submitPaymentProof(string $path, ?string $paymentMethod = 'transfer'): void
    {
        $updates = [
            'payment_proof_path' => $path,
            'payment_method' => $paymentMethod ?? $this->payment_method,
        ];

        if (in_array($this->status, [self::STATUS_UNPAID, self::STATUS_OVERDUE], true)) {
            $updates['status'] = self::STATUS_PENDING_VERIFICATION;
        }

        $this->forceFill($updates)->save();
    }
}
