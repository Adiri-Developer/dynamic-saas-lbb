<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\StudentGradeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentGrade extends Model
{
    /** @use HasFactory<StudentGradeFactory> */
    use BelongsToTenant, HasFactory;

    public const TYPE_QUIZ = 'quiz';

    public const TYPE_ASSIGNMENT = 'assignment';

    public const TYPE_EXAM = 'exam';

    public const TYPE_TRYOUT = 'tryout';

    /**
     * Assessment type labels in Bahasa Indonesia.
     *
     * @var array<string, string>
     */
    public const TYPE_LABELS = [
        self::TYPE_QUIZ => 'Kuis',
        self::TYPE_ASSIGNMENT => 'Tugas',
        self::TYPE_EXAM => 'Ujian',
        self::TYPE_TRYOUT => 'Tryout',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'student_id',
        'classroom_id',
        'tutor_id',
        'subject',
        'assessment_title',
        'assessment_type',
        'score',
        'max_score',
        'assessed_at',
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
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'assessed_at' => 'date',
        ];
    }

    /**
     * Student who earned this grade.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Classroom this grade belongs to.
     *
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * Tutor who recorded this grade.
     *
     * @return BelongsTo<Tutor, $this>
     */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }
}
