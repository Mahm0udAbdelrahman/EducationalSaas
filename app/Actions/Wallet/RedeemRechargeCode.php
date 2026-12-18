<?php

namespace App\Actions\Wallet;

use App\Enums\WalletTransactionType;
use App\Exceptions\WalletOperationFailed;
use App\Models\RechargeCode;
use App\Models\Student;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

/**
 * Adds a prepaid code's value to a student's wallet. The code row is locked, so it can only ever be used once.
 */
class RedeemRechargeCode
{
    /**
     * @throws WalletOperationFailed
     */
    public function handle(Student $student, string $code): WalletTransaction
    {
        return DB::transaction(function () use ($student, $code): WalletTransaction {
            $rechargeCode = RechargeCode::query()->where('code', GenerateRechargeCodes::normalize($code))->lockForUpdate()->first();

            match (true) {
                $rechargeCode === null => throw WalletOperationFailed::invalidCode(),
                $rechargeCode->isRedeemed() => throw WalletOperationFailed::codeUsed(),
                $rechargeCode->isExpired() => throw WalletOperationFailed::codeExpired(),
                default => null,
            };

            $rechargeCode->update(['redeemed_by' => $student->getKey(), 'redeemed_at' => now()]);

            return $student->walletTransactions()->create([
                'amount' => $rechargeCode->amount,
                'type' => WalletTransactionType::Recharge,
                'description' => __('Recharge code :code', ['code' => $rechargeCode->formattedCode()]),
                'recharge_code_id' => $rechargeCode->getKey(),
            ]);
        });
    }
}
