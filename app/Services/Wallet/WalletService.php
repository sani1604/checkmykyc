<?php

namespace App\Services\Wallet;

use App\Enums\WalletTransactionType;
use App\Models\Organisation;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

class InsufficientBalanceException extends \RuntimeException
{
}

/**
 * The ONLY entry point for money movement (PRD §6 / §16).
 * Every credit/debit runs inside a transaction with a pessimistic
 * lock on the wallet row, so concurrent calls can never overdraw.
 */
class WalletService
{
    public function ensureFor(Organisation $organisation): Wallet
    {
        return Wallet::firstOrCreate(['organisation_id' => $organisation->id]);
    }

    public function credit(
        Organisation $organisation,
        float $amount,
        WalletTransactionType $type = WalletTransactionType::Credit,
        array $options = [],
    ): WalletTransaction {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Credit amount must be positive.');
        }

        return $this->mutate($organisation, $amount, $type, $options, function (Wallet $wallet, float $amount) {
            $wallet->balance = (float) $wallet->balance + $amount;
            $wallet->lifetime_credit = (float) $wallet->lifetime_credit + $amount;
        });
    }

    public function debit(
        Organisation $organisation,
        float $amount,
        array $options = [],
    ): WalletTransaction {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Debit amount must be positive.');
        }

        return $this->mutate($organisation, $amount, WalletTransactionType::Debit, $options, function (Wallet $wallet, float $amount) {
            $available = (float) $wallet->balance - (float) $wallet->locked_amount;
            if ($available + 1e-9 < $amount) {
                throw new InsufficientBalanceException(
                    sprintf('Insufficient balance: available %.2f, required %.2f', $available, $amount)
                );
            }
            $wallet->balance = (float) $wallet->balance - $amount;
            $wallet->lifetime_debit = (float) $wallet->lifetime_debit + $amount;
        });
    }

    /**
     * Idempotent mutation core: same idempotency_key never charges twice.
     */
    private function mutate(
        Organisation $organisation,
        float $amount,
        WalletTransactionType $type,
        array $options,
        callable $apply,
    ): WalletTransaction {
        $idempotencyKey = $options['idempotency_key'] ?? null;

        return DB::transaction(function () use ($organisation, $amount, $type, $options, $apply, $idempotencyKey) {
            if ($idempotencyKey !== null) {
                $existing = WalletTransaction::where('idempotency_key', $idempotencyKey)->first();
                if ($existing !== null) {
                    return $existing;
                }
            }

            $wallet = Wallet::where('organisation_id', $organisation->id)
                ->lockForUpdate()
                ->first();

            if ($wallet === null) {
                $wallet = Wallet::create(['organisation_id' => $organisation->id]);
                $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();
            }

            $apply($wallet, $amount);
            $wallet->version = (int) $wallet->version + 1;
            $wallet->save();

            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => (float) $wallet->balance,
                'reference_type' => $options['reference_type'] ?? null,
                'reference_id' => $options['reference_id'] ?? null,
                'request_id' => $options['request_id'] ?? null,
                'idempotency_key' => $idempotencyKey,
                'status' => 'completed',
                'note' => $options['note'] ?? null,
                'performed_by' => $options['performed_by'] ?? null,
            ]);
        }, attempts: 3);
    }
}
