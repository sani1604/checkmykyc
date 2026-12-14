<?php

namespace App\Enums;

enum OnboardingStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case InReview = 'in_review';
    case Query = 'query';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Submitted',
            self::InReview => 'In review',
            self::Query => 'Query raised',
            self::Verified => 'Verified',
            self::Rejected => 'Rejected',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-600',
            self::Submitted => 'bg-amber-100 text-amber-700',
            self::InReview => 'bg-blue-100 text-blue-700',
            self::Query => 'bg-orange-100 text-orange-700',
            self::Verified => 'bg-emerald-100 text-emerald-700',
            self::Rejected => 'bg-rose-100 text-rose-700',
        };
    }
}
