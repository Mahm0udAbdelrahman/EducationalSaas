<?php

namespace App\Actions\Courses;

use App\Enums\WalletTransactionType;
use App\Exceptions\WalletOperationFailed;
use App\Models\Course;
use App\Models\CoursePurchase;
use App\Models\Student;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

/**
 * Pays for a course from the student's wallet. The student's row is locked while the balance is
 * checked, so two purchases at once cannot spend the same money twice. An expired purchase is renewed.
 */
class PurchaseCourse
{
    /**
     * @throws WalletOperationFailed
     */
    public function handle(Student $student, Course $course, ?User $paidBy = null): CoursePurchase
    {
        if (! $course->is_published || ! Course::query()->offeredTo($student)->whereKey($course->getKey())->exists()) {
            throw WalletOperationFailed::courseUnavailable();
        }

        return DB::transaction(function () use ($student, $course, $paidBy): CoursePurchase {
            Student::query()->whereKey($student->getKey())->lockForUpdate()->first();

            if ($course->activePurchaseOf($student) !== null) {
                throw WalletOperationFailed::alreadyPurchased();
            }

            $price = BigDecimal::of($course->price);
            $balance = $student->walletBalance();

            if ($balance->isLessThan($price)) {
                throw WalletOperationFailed::insufficientBalance((string) $price->minus($balance));
            }

            if ($price->isPositive()) {
                $student->walletTransactions()->create([
                    'amount' => (string) $price->negated(),
                    'type' => WalletTransactionType::Purchase,
                    'description' => __('Course: :title', ['title' => $course->title]),
                    'course_id' => $course->getKey(),
                    'created_by' => $paidBy?->getKey(),
                ]);
            }

            return CoursePurchase::query()->updateOrCreate(
                ['course_id' => $course->getKey(), 'student_id' => $student->getKey()],
                [
                    'price' => (string) $price,
                    'purchased_at' => now(),
                    'expires_at' => $course->access_days === null ? null : now()->addDays($course->access_days),
                ],
            );
        });
    }
}
