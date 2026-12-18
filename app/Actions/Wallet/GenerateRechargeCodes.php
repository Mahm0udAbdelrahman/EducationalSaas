<?php

namespace App\Actions\Wallet;

use App\Models\RechargeCode;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Creates a batch of prepaid codes to print and sell. Codes use 12 characters without look-alikes
 * (no 0/O, 1/I/L), so they are easy to type and impossible to guess.
 */
class GenerateRechargeCodes
{
    public const int MAX_PER_BATCH = 500;

    private const string ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const int LENGTH = 12;

    /**
     * @return Collection<int, RechargeCode>
     */
    public function handle(int $count, string $amount, string $batch, User $createdBy, ?CarbonInterface $expiresAt = null): Collection
    {
        $count = min($count, self::MAX_PER_BATCH);

        return DB::transaction(fn (): Collection => collect(range(1, $count))->map(fn (): RechargeCode => RechargeCode::query()->create([
            'code' => $this->uniqueCode(),
            'amount' => $amount,
            'batch' => $batch,
            'created_by' => $createdBy->getKey(),
            'expires_at' => $expiresAt,
        ])));
    }

    public static function normalize(string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    private function uniqueCode(): string
    {
        do {
            $code = '';

            for ($i = 0; $i < self::LENGTH; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (RechargeCode::query()->where('code', $code)->exists());

        return $code;
    }
}
