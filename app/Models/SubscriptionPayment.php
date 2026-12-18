<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Database\Factories\SubscriptionPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Money a center or teacher paid the platform, and the period it bought.
 *
 * @property PaymentMethod $method
 * @property Carbon $covers_from
 * @property Carbon $covers_until
 * @property Carbon $paid_at
 */
#[Fillable(['tenant_id', 'plan_id', 'amount', 'months', 'method', 'reference', 'covers_from', 'covers_until', 'recorded_by', 'paid_at', 'notes'])]
class SubscriptionPayment extends Model
{
    /** @use HasFactory<SubscriptionPaymentFactory> */
    use CentralConnection, HasFactory;

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'recorded_by');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
            'covers_from' => 'date',
            'covers_until' => 'date',
            'paid_at' => 'datetime',
        ];
    }
}
