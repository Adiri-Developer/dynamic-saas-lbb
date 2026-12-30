<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\TutorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tutor extends Model
{
    /** @use HasFactory<TutorFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'user_id',
        'name',
        'email',
        'phone',
        'subjects',
        'rate_per_session',
        'bio',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate_per_session' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Optional portal user account for tutor.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Classrooms where this tutor teaches or acts as mentor.
     *
     * @return HasMany<Classroom, $this>
     */
    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class);
    }

    /**
     * Teaching sessions assigned to this tutor.
     *
     * @return HasMany<ClassSession, $this>
     */
    public function classSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    /**
     * Monthly payroll records for this tutor.
     *
     * @return HasMany<TutorPayroll, $this>
     */
    public function payrolls(): HasMany
    {
        return $this->hasMany(TutorPayroll::class);
    }

    /**
     * Grades recorded by this tutor.
     *
     * @return HasMany<StudentGrade, $this>
     */
    public function grades(): HasMany
    {
        return $this->hasMany(StudentGrade::class);
    }

    /**
     * Learning materials uploaded by this tutor.
     *
     * @return HasMany<LearningMaterial, $this>
     */
    public function learningMaterials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class);
    }
}
