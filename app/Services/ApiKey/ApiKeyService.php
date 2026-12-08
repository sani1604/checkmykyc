<?php

namespace App\Services\ApiKey;

use App\Enums\ApiKeyType;
use App\Models\ApiKey;
use App\Models\Organisation;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Issues and resolves customer API keys.
 * Raw key is returned exactly once at creation; only the SHA-256
 * hash is persisted (PRD §3 "api_keys").
 */
class ApiKeyService
{
    public const PREFIX = 'cyk';

    /**
     * @return array{key: ApiKey, raw: string}
     */
    public function issue(
        Organisation $organisation,
        ApiKeyType $type,
        string $name,
        ?array $permissions = null,
    ): array {
        $random = Str::random(40);
        $raw = sprintf('%s_%s_%s', self::PREFIX, $type->value, $random);

        $key = ApiKey::create([
            'organisation_id' => $organisation->id,
            'name' => $name,
            'key_prefix' => substr($raw, 0, 13), // e.g. cyk_test_a1b2
            'key_hash' => hash('sha256', $raw),
            'type' => $type,
            'permissions' => $permissions,
        ]);

        return ['key' => $key, 'raw' => $raw];
    }

    public function findByRaw(string $raw): ?ApiKey
    {
        if ($raw === '') {
            return null;
        }

        return ApiKey::where('key_hash', hash('sha256', $raw))->first();
    }

    public function revoke(ApiKey $key): void
    {
        $key->update(['revoked_at' => now()]);
    }
}
