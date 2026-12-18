<?php

namespace App\Actions\Wallet;

use App\Enums\WalletTransactionType;
use App\Models\Student;
use App\Models\User;
use App\Models\WalletTransaction;

/**
 * Money handed in at the center to top up a student's online wallet.
 */
class DepositToWallet
{
    public function handle(Student $student, string $amount, User $receivedBy, ?string $note = null): WalletTransaction
    {
        return $student->walletTransactions()->create([
            'amount' => $amount,
            'type' => WalletTransactionType::Deposit,
            'description' => $note ?: __('Deposit at the center'),
            'created_by' => $receivedBy->getKey(),
        ]);
    }
}
