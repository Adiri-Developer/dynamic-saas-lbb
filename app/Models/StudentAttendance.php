<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\StudentAttendanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAttendance extends Model
{
    /** @use HasFactory<StudentAttendanceFactory> */
    use BelongsToTenant, HasFactory;

    public const STATUS_PRESENT = 'present';

    public const STATUS_EXCUSED = 'excused';

    public const STATUS_SICK = 'sick';

    public const STATUS_ABSENT = 'absent';

    /**
     * Attendance status labels in Bahasa Indonesia.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_PRESENT => 'Hadir',
        self::STATUS_EXCUSED => 'Izin',
        self::STATUS_SICK => 'Sakit',
        self::STATUS_ABSENT => 'Alpa',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'class_session_id',
        'student_id',
        'status',
        'notes',
    ];

    /**
     * Session this attendance record belongs to.
     *
     * @return BelongsTo<ClassSession, $this>
     */
    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    /**
     * Student this attendance record belongs to.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
