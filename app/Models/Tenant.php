<?php

namespace App\Models;

use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    public const TEMPLATE_CLASSIC = 'classic';

    public const TEMPLATE_MODERN = 'modern';

    public const TEMPLATE_MINIMAL = 'minimal';

    /**
     * Available landing page templates with metadata.
     *
     * @var array<string, array{label: string, description: string, is_premium: bool}>
     */
    public const LANDING_TEMPLATES = [
        self::TEMPLATE_CLASSIC => [
            'label' => 'Klasik',
            'description' => 'Tata letak seimbang dengan hero tengah, daftar program, tutor, kelas, dan formulir pendaftaran.',
            'is_premium' => false,
        ],
        self::TEMPLATE_MODERN => [
            'label' => 'Modern Split',
            'description' => 'Hero dua kolom modern dengan aksen warna lembaga kuat, ringkasan statistik, dan kartu kontras.',
            'is_premium' => true,
        ],
        self::TEMPLATE_MINIMAL => [
            'label' => 'Minimalis Editorial',
            'description' => 'Tampilan bersih dan elegan berfokus pada tipografi, ruang lega, dan konversi pendaftaran.',
            'is_premium' => true,
        ],
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'domain',
        'phone',
        'address',
        'description',
        'logo_path',
        'primary_color',
        'landing_template',
        'is_active',
        'settings',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'logo_url',
    ];

    /**
     * Get the tenant's public logo URL.
     */
    public function getLogoUrlAttribute(): ?string
    {
        if (empty($this->logo_path)) {
            return null;
        }

        return Storage::disk('public')->url($this->logo_path);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'settings' => 'array',
        ];
    }

    /**
     * Get the users associated with this tenant.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get the roles associated with this tenant.
     *
     * @return HasMany<Role, $this>
     */
    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    /**
     * Get the students associated with this tenant.
     *
     * @return HasMany<Student, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * Get the tutors associated with this tenant.
     *
     * @return HasMany<Tutor, $this>
     */
    public function tutors(): HasMany
    {
        return $this->hasMany(Tutor::class);
    }

    /**
     * Get the programs associated with this tenant.
     *
     * @return HasMany<Program, $this>
     */
    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    /**
     * Get the classrooms associated with this tenant.
     *
     * @return HasMany<Classroom, $this>
     */
    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class);
    }

    /**
     * Get the student registrations associated with this tenant.
     *
     * @return HasMany<StudentRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(StudentRegistration::class);
    }

    /**
     * Get the class schedules associated with this tenant.
     *
     * @return HasMany<ClassSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(ClassSchedule::class);
    }

    /**
     * Alias for schedules relation.
     *
     * @return HasMany<ClassSchedule, $this>
     */
    public function classSchedules(): HasMany
    {
        return $this->schedules();
    }

    /**
     * Get the class sessions associated with this tenant.
     *
     * @return HasMany<ClassSession, $this>
     */
    public function classSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    /**
     * Get the student attendance records associated with this tenant.
     *
     * @return HasMany<StudentAttendance, $this>
     */
    public function studentAttendances(): HasMany
    {
        return $this->hasMany(StudentAttendance::class);
    }

    /**
     * Get the invoices associated with this tenant.
     *
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Get the tutor payrolls associated with this tenant.
     *
     * @return HasMany<TutorPayroll, $this>
     */
    public function tutorPayrolls(): HasMany
    {
        return $this->hasMany(TutorPayroll::class);
    }

    /**
     * Get the notification logs associated with this tenant.
     *
     * @return HasMany<NotificationLog, $this>
     */
    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    /**
     * Get all subscription records associated with this tenant.
     *
     * @return HasMany<TenantSubscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class);
    }

    /**
     * Get all student grades associated with this tenant.
     *
     * @return HasMany<StudentGrade, $this>
     */
    public function studentGrades(): HasMany
    {
        return $this->hasMany(StudentGrade::class);
    }

    /**
     * Get all learning materials associated with this tenant.
     *
     * @return HasMany<LearningMaterial, $this>
     */
    public function learningMaterials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class);
    }

    /**
     * Resolve the currently active subscription for this tenant.
     */
    public function activeSubscription(): ?TenantSubscription
    {
        return TenantSubscription::withoutGlobalScopes()
            ->with('plan')
            ->where('tenant_id', $this->id)
            ->where('status', TenantSubscription::STATUS_ACTIVE)
            ->where(function ($query): void {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            })
            ->latest('starts_at')
            ->latest('id')
            ->first();
    }

    /**
     * Resolve the tenant's active plan (falls back to the free plan if one exists).
     */
    public function currentPlan(): ?Plan
    {
        $subscription = $this->activeSubscription();
        if ($subscription?->plan) {
            return $subscription->plan;
        }

        return Plan::query()
            ->where('slug', 'free')
            ->where('is_active', true)
            ->first();
    }

    /**
     * Determine whether this tenant's current plan enables a feature.
     */
    public function hasFeature(string $feature): bool
    {
        $plan = $this->currentPlan();

        return $plan ? $plan->hasFeature($feature) : false;
    }
}
