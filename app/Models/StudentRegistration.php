<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\StudentRegistrationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentRegistration extends Model
{
    /** @use HasFactory<StudentRegistrationFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'program_id',
        'student_name',
        'gender',
        'school',
        'grade',
        'phone',
        'email',
        'parent_name',
        'parent_phone',
        'address',
        'notes',
        'status',
        'converted_student_id',
    ];

    /**
     * Status constants.
     */
    public const STATUS_NEW = 'new';

    public const STATUS_CONTACTED = 'contacted';

    public const STATUS_REGISTERED = 'registered';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Status labels in Bahasa Indonesia.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_NEW => 'Baru',
        self::STATUS_CONTACTED => 'Dihubungi',
        self::STATUS_REGISTERED => 'Terdaftar',
        self::STATUS_CANCELLED => 'Batal',
    ];

    /**
     * Program that the student applied for.
     *
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * Converted student record if accepted.
     *
     * @return BelongsTo<Student, $this>
     */
    public function convertedStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'converted_student_id');
    }

    /**
     * Convert this registration into a Student model record.
     */
    public function convertToStudent(): Student
    {
        if ($this->converted_student_id && $this->convertedStudent) {
            return $this->convertedStudent;
        }

        $student = Student::create([
            'tenant_id' => $this->tenant_id,
            'name' => $this->student_name,
            'gender' => $this->gender,
            'school' => $this->school,
            'grade' => $this->grade,
            'phone' => $this->phone,
            'parent_name' => $this->parent_name,
            'parent_phone' => $this->parent_phone,
            'address' => $this->address,
            'status' => 'active',
        ]);

        $this->update([
            'status' => self::STATUS_REGISTERED,
            'converted_student_id' => $student->id,
        ]);

        return $student;
    }
}
