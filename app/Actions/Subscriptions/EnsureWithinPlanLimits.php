<?php

namespace App\Actions\Subscriptions;

use App\Enums\UserRole;
use App\Exceptions\PlanLimitReached;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;

/**
 * Stops a platform from adding students or staff beyond what its plan allows.
 * Runs before every user is created, whichever screen or import creates it. The owner is never counted.
 */
class EnsureWithinPlanLimits
{
    /**
     * @throws PlanLimitReached
     */
    public function handle(User $user): void
    {
        $plan = $this->plan();

        if ($plan === null) {
            return;
        }

        if ($user->role === UserRole::Student && ! $this->hasRoomForStudents($plan)) {
            throw PlanLimitReached::students($plan->max_students);
        }

        if (in_array($user->role, [UserRole::Teacher, UserRole::Assistant], strict: true) && ! $this->hasRoomForStaff($plan)) {
            throw PlanLimitReached::staff($plan->max_staff);
        }
    }

    /**
     * For screens that want to warn before the user fills a form.
     */
    public function canAddStudents(int $count = 1): bool
    {
        $plan = $this->plan();

        return $plan?->max_students === null
            || User::query()->where('role', UserRole::Student)->count() + $count <= $plan->max_students;
    }

    public function canAddStaff(): bool
    {
        $plan = $this->plan();

        return $plan?->max_staff === null
            || User::query()->whereIn('role', [UserRole::Teacher, UserRole::Assistant])->count() < $plan->max_staff;
    }

    /**
     * The message to show when the plan is full, or null when there is room.
     */
    public function studentLimitMessage(): ?string
    {
        return $this->canAddStudents() ? null : PlanLimitReached::students($this->plan()->max_students)->getMessage();
    }

    public function staffLimitMessage(): ?string
    {
        return $this->canAddStaff() ? null : PlanLimitReached::staff($this->plan()->max_staff)->getMessage();
    }

    private function hasRoomForStudents(Plan $plan): bool
    {
        return $plan->max_students === null || $this->canAddStudents();
    }

    private function hasRoomForStaff(Plan $plan): bool
    {
        return $plan->max_staff === null || $this->canAddStaff();
    }

    private function plan(): ?Plan
    {
        $tenant = tenancy()->tenant;

        return $tenant instanceof Tenant ? $tenant->plan : null;
    }
}
