<?php

namespace App\Models;

use Database\Factories\RechargeCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A prepaid card code sold at the center (or by a bookshop) that a student types in to top up their wallet.
 *
 * @property string $amount
 * @property Carbon|null $redeemed_at
 * @property Carbon|null $expires_at
 */
#[Fillable(['code', 'amount', 'batch', 'created_by', 'redeemed_by', 'redeemed_at', 'expires_at'])]
class RechargeCode extends Model
{
    /** @use HasFactory<RechargeCodeFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Student, $this>
     */
    public function redeemedBy(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'redeemed_by');
    }

    public function isRedeemed(): bool
    {
        return $this->redeemed_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at?->isPast() ?? false;
    }

    /**
     * Groups of four characters, easier to read off a card: ABCD-EFGH-JKMN.
     */
    public function formattedCode(): string
    {
        return implode('-', str_split($this->code, 4));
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
            'redeemed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
