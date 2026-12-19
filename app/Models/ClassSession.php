<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\ClassSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassSession extends Model
{
    /** @use HasFactory<ClassSessionFactory> */
    use BelongsToTenant, HasFactory;

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Session status labels in Bahasa Indonesia.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_SCHEDULED => 'Terjadwal',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    public const TUTOR_STATUS_SCHEDULED = 'scheduled';

    public const TUTOR_STATUS_PRESENT = 'present';

    public const TUTOR_STATUS_ABSENT = 'absent';

    public const TUTOR_STATUS_SUBSTITUTE = 'substitute';

    public const TUTOR_STATUS_CANCELLED = 'cancelled';

    /**
     * Tutor attendance status labels in Bahasa Indonesia.
     *
     * @var array<string, string>
     */
    public const TUTOR_STATUS_LABELS = [
        self::TUTOR_STATUS_SCHEDULED => 'Terjadwal',
        self::TUTOR_STATUS_PRESENT => 'Hadir',
        self::TUTOR_STATUS_ABSENT => 'Tidak Hadir',
        self::TUTOR_STATUS_SUBSTITUTE => 'Tutor Pengganti',
        self::TUTOR_STATUS_CANCELLED => 'Dibatalkan',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'classroom_id',
        'class_schedule_id',
        'tutor_id',
        'session_date',
        'start_time',
        'end_time',
        'topic',
        'notes',
        'tutor_status',
        'tutor_fee_snapshot',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'tutor_fee_snapshot' => 'decimal:2',
        ];
    }

    /**
     * Snapshot the tutor's fee per session when a payable session is saved without an explicit fee.
     */
    protected static function booted(): void
    {
        static::saving(function (ClassSession $session): void {
            if ($session->tutor_fee_snapshot === null && $session->isPayableForTutor()) {
                $rate = Tutor::withoutGlobalScopes()
                    ->where('tenant_id', $session->tenant_id)
                    ->whereKey($session->tutor_id)
                    ->value('rate_per_session');

                if ($rate !== null) {
                    $session->tutor_fee_snapshot = $rate;
                }
            }
        });
    }

    /**
     * Classroom this session belongs to.
     *
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * Weekly schedule template that originated this session.
     *
     * @return BelongsTo<ClassSchedule, $this>
     */
    public function classSchedule(): BelongsTo
    {
        return $this->belongsTo(ClassSchedule::class);
    }

    /**
     * Tutor who teaches this session.
     *
     * @return BelongsTo<Tutor, $this>
     */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    /**
     * Student attendance entries for this session.
     *
     * @return HasMany<StudentAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(StudentAttendance::class);
    }

    /**
     * Ensure an attendance row exists for every student enrolled in the classroom.
     */
    public function syncStudentAttendances(): int
    {
        $studentIds = $this->classroom()
            ->first()
            ?->students()
            ->where('students.status', 'active')
            ->pluck('students.id') ?? collect();

        $created = 0;

        foreach ($studentIds as $studentId) {
            $attendance = StudentAttendance::withoutGlobalScopes()->firstOrCreate(
                [
                    'class_session_id' => $this->id,
                    'student_id' => $studentId,
                ],
                [
                    'tenant_id' => $this->tenant_id,
                    'status' => StudentAttendance::STATUS_PRESENT,
                ]
            );

            if ($attendance->wasRecentlyCreated) {
                $created++;
            }
        }

        return $created;
    }

    /**
     * Determine whether the tutor counts as having taught this session for payroll.
     */
    public function isPayableForTutor(): bool
    {
        return $this->tutor_id !== null
            && $this->status !== self::STATUS_CANCELLED
            && in_array($this->tutor_status, [self::TUTOR_STATUS_PRESENT, self::TUTOR_STATUS_SUBSTITUTE], true);
    }
}
