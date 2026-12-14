<?php

namespace App\Enums;

enum OnboardingDocType: string
{
    case PanCard = 'pan_card';
    case Aadhaar = 'aadhaar';
    case IncorporationCertificate = 'incorporation_certificate';
    case GstCertificate = 'gst_certificate';
    case AddressProof = 'address_proof';
    case BankStatement = 'bank_statement';
    case Photo = 'photo';

    public function label(): string
    {
        return match ($this) {
            self::PanCard => 'PAN card',
            self::Aadhaar => 'Aadhaar card',
            self::IncorporationCertificate => 'Certificate of incorporation',
            self::GstCertificate => 'GST registration certificate',
            self::AddressProof => 'Address proof',
            self::BankStatement => 'Bank statement (last 3 months)',
            self::Photo => 'Photo of authorised signatory',
        };
    }

    public function isRequiredFor(string $clientType): bool
    {
        return match ($this) {
            self::PanCard, self::AddressProof, self::BankStatement, self::Photo => true,
            self::IncorporationCertificate => in_array($clientType, ['company', 'llp', 'partnership'], true),
            self::GstCertificate => false,
            self::Aadhaar => false,
        };
    }
}
