<?php

namespace App\Services\Security;

/**
 * Redaction layer (PRD §14 / non-negotiable): every piece of data that is
 * persisted in api_logs or audit logs passes through here first.
 * PANs are masked to last 4, names and dates of birth are stripped,
 * credentials (Authorization / x-api-key / tokens) are never stored.
 */
class Redactor
{
    /** Keys whose values are replaced entirely with [REDACTED]. */
    private const REDACT_KEYS = [
        'authorization', 'x-api-key', 'api_key', 'apikey', 'token',
        'password', 'secret', 'jwt', 'access_token',
    ];

    /** Keys whose values are masked down to a safe form. */
    private const MASK_KEYS = [
        'pan' => 'pan',
        'date_of_birth' => 'text',
        'dob' => 'text',
        'name_as_per_pan' => 'text',
        'name' => 'text',
        'father_name' => 'text',
        'mobile' => 'mobile',
        'phone' => 'mobile',
        'email' => 'email',
        'aadhaar' => 'id',
        'aadhaar_number' => 'id',
    ];

    public static function maskPan(?string $pan): string
    {
        if ($pan === null || $pan === '') {
            return '[REDACTED]';
        }
        if (strlen($pan) < 6) {
            return '*****';
        }

        return str_repeat('X', strlen($pan) - 4).substr($pan, -4);
    }

    public static function maskText(?string $value): string
    {
        if ($value === null || $value === '') {
            return '[REDACTED]';
        }
        $value = trim($value);
        if (strlen($value) <= 2) {
            return '**';
        }

        return $value[0].str_repeat('*', min(8, strlen($value) - 1));
    }

    public static function maskMobile(?string $value): string
    {
        if ($value === null || strlen($value) < 4) {
            return '[REDACTED]';
        }

        return str_repeat('*', strlen($value) - 4).substr($value, -4);
    }

    public static function maskEmail(?string $value): string
    {
        if ($value === null || ! str_contains($value, '@')) {
            return '[REDACTED]';
        }
        [$local, $domain] = explode('@', $value, 2);

        return (isset($local[0]) ? $local[0] : '*').'***@'.$domain;
    }

    /**
     * Recursively redact an arbitrary payload (request or response body).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function payload(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            $lower = strtolower((string) $key);

            if (in_array($lower, self::REDACT_KEYS, true)) {
                $out[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $out[$key] = self::payload($value);

                continue;
            }

            $rule = self::MASK_KEYS[$lower] ?? null;
            if ($rule !== null && is_scalar($value)) {
                $string = (string) $value;
                $out[$key] = match ($rule) {
                    'pan' => self::maskPan($string),
                    'mobile' => self::maskMobile($string),
                    'email' => self::maskEmail($string),
                    'id' => strlen($string) > 4 ? str_repeat('X', strlen($string) - 4).substr($string, -4) : '****',
                    default => self::maskText($string),
                };

                continue;
            }

            $out[$key] = $value;
        }

        return $out;
    }
}
