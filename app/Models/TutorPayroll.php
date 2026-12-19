<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\TutorPayrollFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TutorPayroll extends Model
{
    /** @use HasFactory<TutorPayrollFactory> */
    use BelongsToTenant, HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PAID = 'paid';

    /**
     * Payroll status labels in Bahasa Indonesia.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_APPROVED => 'Disetujui',
        self::STATUS_PAID => 'Dibayar',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'tutor_id',
        'period_month',
        'period_year',
        'total_sessions',
        'rate_per_session',
        'base_amount',
        'bonus',
        'deduction',
        'total_amount',
        'status',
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
            'total_sessions' => 'integer',
            'rate_per_session' => 'decimal:2',
            'base_amount' => 'decimal:2',
            'bonus' => 'decimal:2',
            'deduction' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Recalculate total amount before saving when adjustments change.
     */
    protected static function booted(): void
    {
        static::saving(function (TutorPayroll $payroll): void {
            $base = (float) $payroll->base_amount;
            $bonus = (float) $payroll->bonus;
            $deduction = (float) $payroll->deduction;
            $payroll->total_amount = max(0, $base + $bonus - $deduction);
        });
    }

    /**
     * Tutor receiving this payroll.
     *
     * @return BelongsTo<Tutor, $this>
     */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    /**
     * Human-readable period label (e.g., "Desember 2026").
     */
    public function getPeriodLabelAttribute(): string
    {
        $month = Invoice::MONTH_LABELS[$this->period_month] ?? (string) $this->period_month;

        return "{$month} {$this->period_year}";
    }

    /**
     * Approve a draft payroll.
     */
    public function approve(): void
    {
        if ($this->status === self::STATUS_DRAFT) {
            $this->forceFill(['status' => self::STATUS_APPROVED])->save();
        }
    }

    /**
     * Mark payroll as paid.
     */
    public function markAsPaid(): void
    {
        $this->forceFill([
            'status' => self::STATUS_PAID,
            'paid_at' => $this->paid_at ?? now(),
        ])->save();
    }
}
