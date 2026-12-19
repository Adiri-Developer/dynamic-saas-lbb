<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Seed the default SaaS subscription plans (Free, Basic, Pro).
     */
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'free',
                'name' => 'Free',
                'description' => 'Cocok untuk LBB rintisan yang baru mulai mendigitalisasi operasional.',
                'price_monthly' => 0,
                'max_students' => 25,
                'max_tutors' => 3,
                'max_classrooms' => 3,
                'features' => [],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'basic',
                'name' => 'Basic',
                'description' => 'Untuk LBB berkembang dengan kebutuhan custom domain dan pembayaran SPP online.',
                'price_monthly' => 149000,
                'max_students' => 150,
                'max_tutors' => 15,
                'max_classrooms' => 20,
                'features' => [
                    Plan::FEATURE_ONLINE_PAYMENT,
                    Plan::FEATURE_CUSTOM_DOMAIN,
                    Plan::FEATURE_PREMIUM_TEMPLATES,
                ],
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'pro',
                'name' => 'Pro',
                'description' => 'Tanpa batas siswa, tutor, dan kelas dengan seluruh fitur otomasi premium.',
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
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}
