<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $fillable = [
        'organisation_id', 'balance', 'locked_amount',
        'lifetime_credit', 'lifetime_debit', 'version',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'locked_amount' => 'decimal:2',
            'lifetime_credit' => 'decimal:2',
            'lifetime_debit' => 'decimal:2',
            'version' => 'integer',
        ];
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function availableBalance(): float
    {
        return (float) $this->balance - (float) $this->locked_amount;
    }
}
