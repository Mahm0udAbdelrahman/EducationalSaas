<?php

namespace App\Models;

use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use Brick\Math\BigDecimal;
use Database\Factories\ChargeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Money a student owes: a group's fee for one month, or for one attended session.
 * The center's share is copied from the group when the charge is made, so later changes keep history intact.
 *
 * @property ChargeType $type
 * @property Carbon|null $period First day of the billed month.
 * @property string $amount
 * @property string $paid_amount Kept in step with the allocations of valid payments.
 * @property Carbon|null $waived_at
 */
#[Fillable(['student_id', 'study_group_id', 'class_session_id', 'type', 'period', 'description', 'amount', 'paid_amount', 'center_share_percentage', 'waived_at', 'waived_by'])]
class Charge extends Model
{
    /** @use HasFactory<ChargeFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return BelongsTo<StudyGroup, $this>
     */
    public function studyGroup(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class);
    }

    /**
     * @return BelongsTo<ClassSession, $this>
     */
    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    /**
     * @return HasMany<PaymentAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function remaining(): BigDecimal
    {
        return $this->waived_at === null
            ? BigDecimal::of($this->amount)->minus($this->paid_amount)
            : BigDecimal::zero();
    }

    public function status(): ChargeStatus
    {
        return match (true) {
            $this->waived_at !== null => ChargeStatus::Waived,
            BigDecimal::of($this->paid_amount)->isGreaterThanOrEqualTo($this->amount) => ChargeStatus::Paid,
            BigDecimal::of($this->paid_amount)->isPositive() => ChargeStatus::PartiallyPaid,
            default => ChargeStatus::Unpaid,
        };
    }

    /**
     * Charges with money still due, oldest first, the order payments settle them in.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function outstanding(Builder $query): void
    {
        $query->whereNull('waived_at')
            ->whereColumn('paid_amount', '<', 'amount')
            ->orderByRaw('coalesce(period, date(created_at))')
            ->orderBy('id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ChargeType::class,
            'period' => 'date',
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'waived_at' => 'datetime',
        ];
    }
}
