<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case Success = 'success';
    case BusinessRejection = 'business_rejection';
    case ValidationFailed = 'validation_failed';
    case ProviderTimeout = 'provider_timeout';
    case ProviderError = 'provider_error';
    case Unknown = 'unknown';
    case Refunded = 'refunded';

    public function isBillableByDefault(): bool
    {
        return in_array($this, [self::Success, self::BusinessRejection], true);
    }
}
