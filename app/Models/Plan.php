<?php

namespace App\Models;

use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    public const FEATURE_CUSTOM_DOMAIN = 'custom_domain';

    public const FEATURE_ONLINE_PAYMENT = 'online_payment';

    public const FEATURE_PREMIUM_TEMPLATES = 'premium_templates';

    public const FEATURE_WHATSAPP_AUTOMATION = 'whatsapp_automation';

    /**
     * Human-readable feature labels in Bahasa Indonesia.
     *
     * @var array<string, string>
     */
    public const FEATURE_LABELS = [
        self::FEATURE_CUSTOM_DOMAIN => 'Custom Domain Lembaga',
        self::FEATURE_ONLINE_PAYMENT => 'Payment Gateway SPP Online',
        self::FEATURE_PREMIUM_TEMPLATES => 'Template Landing Page Premium',
        self::FEATURE_WHATSAPP_AUTOMATION => 'Otomasi Notifikasi WhatsApp',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'price_monthly',
        'max_students',
        'max_tutors',
        'max_classrooms',
        'features',
        'is_active',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_monthly' => 'decimal:2',
            'max_students' => 'integer',
            'max_tutors' => 'integer',
            'max_classrooms' => 'integer',
            'features' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Subscriptions tied to this plan.
     *
     * @return HasMany<TenantSubscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class);
    }

    /**
     * Determine whether this plan enables a given feature flag.
     */
    public function hasFeature(string $feature): bool
    {
        $features = $this->features ?? [];

        return in_array($feature, $features, true) || ($features[$feature] ?? false) === true;
    }

    /**
     * Determine whether this plan is free.
     */
    public function isFree(): bool
    {
        return (float) $this->price_monthly <= 0;
    }
}
