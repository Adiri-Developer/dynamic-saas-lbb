<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Plan;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\Tutor;
use Illuminate\Support\Facades\DB;

class SubscriptionLimitService
{
    /**
     * Get current resource usage and limits for a tenant.
     *
     * @return array{
     *     plan: Plan|null,
     *     subscription: TenantSubscription|null,
     *     students: array{used: int, limit: int|null, remaining: int|null},
     *     tutors: array{used: int, limit: int|null, remaining: int|null},
     *     classrooms: array{used: int, limit: int|null, remaining: int|null}
     * }
     */
    public function getUsage(Tenant $tenant): array
    {
        $subscription = $tenant->activeSubscription();
        $plan = $subscription?->plan ?? $tenant->currentPlan();

        $studentsUsed = Student::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count();
        $tutorsUsed = Tutor::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count();
        $classroomsUsed = Classroom::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count();

        return [
            'plan' => $plan,
            'subscription' => $subscription,
            'students' => $this->formatQuota($studentsUsed, $plan?->max_students),
            'tutors' => $this->formatQuota($tutorsUsed, $plan?->max_tutors),
            'classrooms' => $this->formatQuota($classroomsUsed, $plan?->max_classrooms),
        ];
    }

    public function canCreateStudent(Tenant $tenant, int $additional = 1): bool
    {
        $limit = $tenant->currentPlan()?->max_students;
        if ($limit === null) {
            return true;
        }

        $used = Student::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count();

        return ($used + $additional) <= $limit;
    }

    public function remainingStudentSlots(Tenant $tenant): ?int
    {
        $limit = $tenant->currentPlan()?->max_students;
        if ($limit === null) {
            return null;
        }

        $used = Student::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count();

        return max(0, $limit - $used);
    }

    public function canCreateTutor(Tenant $tenant, int $additional = 1): bool
    {
        $limit = $tenant->currentPlan()?->max_tutors;
        if ($limit === null) {
            return true;
        }

        $used = Tutor::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count();

        return ($used + $additional) <= $limit;
    }

    public function canCreateClassroom(Tenant $tenant, int $additional = 1): bool
    {
        $limit = $tenant->currentPlan()?->max_classrooms;
        if ($limit === null) {
            return true;
        }

        $used = Classroom::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count();

        return ($used + $additional) <= $limit;
    }

    public function hasFeature(Tenant $tenant, string $feature): bool
    {
        return $tenant->hasFeature($feature);
    }

    /**
     * Activate or switch a tenant's subscription plan cleanly inside a transaction.
     */
    public function assignPlan(
        Tenant $tenant,
        Plan $plan,
        int $months = 1,
        string $status = TenantSubscription::STATUS_ACTIVE,
        ?string $externalReference = null,
    ): TenantSubscription {
        return DB::transaction(function () use ($tenant, $plan, $months, $status, $externalReference): TenantSubscription {
            if ($status === TenantSubscription::STATUS_ACTIVE) {
                TenantSubscription::withoutGlobalScopes()
                    ->where('tenant_id', $tenant->id)
                    ->where('status', TenantSubscription::STATUS_ACTIVE)
                    ->update(['status' => TenantSubscription::STATUS_CANCELLED]);
            }

            return TenantSubscription::withoutGlobalScopes()->create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'status' => $status,
                'starts_at' => now(),
                'ends_at' => $plan->isFree() ? null : now()->addMonths(max(1, $months)),
                'billing_cycle' => 'monthly',
                'external_reference' => $externalReference,
            ]);
        });
    }

    /**
     * @return array{used: int, limit: int|null, remaining: int|null}
     */
    private function formatQuota(int $used, ?int $limit): array
    {
        return [
            'used' => $used,
            'limit' => $limit,
            'remaining' => $limit === null ? null : max(0, $limit - $used),
        ];
    }
}
