<?php

namespace Tests\Feature;

use App\Enums\WalletTransactionType;
use App\Models\Organisation;
use App\Services\Wallet\InsufficientBalanceException;
use App\Services\Wallet\WalletService;
use Tests\Concerns\RefreshesDatabaseSafely;
use Tests\TestCase;

/**
 * PRD §14.5 — money movement only through WalletService.
 */
class WalletServiceTest extends TestCase
{
    use RefreshesDatabaseSafely;

    private WalletService $wallet;

    private Organisation $org;

    protected function setUp(): void
    {
        parent::setUp();

        $this->refreshDatabaseSafely();

        $this->wallet = app(WalletService::class);
        $this->org = Organisation::create(['name' => 'Wallet Test Org']);
    }

    public function test_credit_increases_balance_and_lifetime_credit(): void
    {
        $this->wallet->credit($this->org, 500.00, WalletTransactionType::Credit, [
            'note' => 'trial',
        ]);

        $this->org->refresh();
        $wallet = $this->org->wallet;

        $this->assertSame(500.00, (float) $wallet->balance);
        $this->assertSame(500.00, (float) $wallet->lifetime_credit);
        $this->assertSame(1, $wallet->version);
    }

    public function test_debit_reduces_balance_and_records_transaction(): void
    {
        $this->wallet->credit($this->org, 500.00);
        $tx = $this->wallet->debit($this->org, 23.00, ['note' => 'pan-verify']);

        $this->org->refresh();

        $this->assertSame(477.00, (float) $this->org->wallet->balance);
        $this->assertSame(23.00, (float) $this->org->wallet->lifetime_debit);
        $this->assertSame(477.00, (float) $tx->balance_after);
        $this->assertSame('completed', $tx->status);
    }

    public function test_debit_beyond_balance_throws_and_leaves_balance_untouched(): void
    {
        $this->wallet->credit($this->org, 100.00);

        try {
            $this->wallet->debit($this->org, 150.00);
            $this->fail('Expected InsufficientBalanceException.');
        } catch (InsufficientBalanceException $e) {
            $this->assertStringContainsString('Insufficient balance', $e->getMessage());
        }

        $this->org->refresh();

        $this->assertSame(100.00, (float) $this->org->wallet->balance);
        $this->assertSame(0, $this->org->wallet->transactions()->where('type', 'debit')->count());
    }

    public function test_idempotency_key_never_charges_twice(): void
    {
        $this->wallet->credit($this->org, 500.00);

        $first = $this->wallet->debit($this->org, 23.00, ['idempotency_key' => 'req-1']);
        $second = $this->wallet->debit($this->org, 23.00, ['idempotency_key' => 'req-1']);

        $this->org->refresh();

        $this->assertSame($first->id, $second->id);
        $this->assertSame(477.00, (float) $this->org->wallet->balance);
        $this->assertSame(1, $this->org->wallet->transactions()->where('idempotency_key', 'req-1')->count());
    }

    public function test_credit_rejects_non_positive_amounts(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->wallet->credit($this->org, 0);
    }

    public function test_sequential_debits_cannot_overdraw(): void
    {
        $this->wallet->credit($this->org, 50.00);
        $this->wallet->debit($this->org, 30.00);
        $this->wallet->debit($this->org, 20.00);

        $this->expectException(InsufficientBalanceException::class);
        $this->wallet->debit($this->org, 0.01);
    }
}
