<?php

namespace App\Enums;

enum WalletTransactionType: string
{
    case Credit = 'credit';
    case Debit = 'debit';
    case Refund = 'refund';
    case ManualCredit = 'manual_credit';
    case ManualDebit = 'manual_debit';
    case Adjustment = 'adjustment';
}
