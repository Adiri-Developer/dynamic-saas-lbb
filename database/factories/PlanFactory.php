<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = fake()->unique()->slug(1);

        return [
            'name' => ucfirst($slug),
            'slug' => $slug,
            'description' => fake()->sentence(),
            'price_monthly' => 0,
            'max_students' => 25,
            'max_tutors' => 3,
            'max_classrooms' => 3,
            'features' => [],
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function basic(): static
    {
        return $this->state(fn () => [
            'name' => 'Basic',
            'slug' => 'basic',
            'price_monthly' => 149000,
            'max_students' => 150,
            'max_tutors' => 15,
            'max_classrooms' => 20,
            'features' => [
                Plan::FEATURE_ONLINE_PAYMENT,
                Plan::FEATURE_CUSTOM_DOMAIN,
                Plan::FEATURE_PREMIUM_TEMPLATES,
            ],
            'sort_order' => 2,
        ]);
    }

    public function pro(): static
    {
        return $this->state(fn () => [
            'name' => 'Pro',
            'slug' => 'pro',
            'price_monthly' => 349000,
            'max_students' => null,
            'max_tutors' => null,
            'max_classrooms' => null,
            'features' => [
                Plan::FEATURE_ONLINE_PAYMENT,
                Plan::FEATURE_CUSTOM_DOMAIN,
                Plan::FEATURE_PREMIUM_TEMPLATES,
                Plan::FEATURE_WHATSAPP_AUTOMATION,
            ],
            'sort_order' => 3,
        ]);
    }
}
