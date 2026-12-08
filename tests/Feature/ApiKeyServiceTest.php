<?php

namespace Tests\Feature;

use App\Enums\ApiKeyType;
use App\Models\Organisation;
use App\Services\ApiKey\ApiKeyService;
use Tests\Concerns\RefreshesDatabaseSafely;
use Tests\TestCase;

/**
 * PRD §3 / §14 — raw API key is shown once; only the SHA-256 hash is stored.
 */
class ApiKeyServiceTest extends TestCase
{
    use RefreshesDatabaseSafely;

    private ApiKeyService $keys;

    private Organisation $org;

    protected function setUp(): void
    {
        parent::setUp();

        $this->refreshDatabaseSafely();

        $this->keys = app(ApiKeyService::class);
        $this->org = Organisation::create(['name' => 'Key Test Org']);
    }

    public function test_issue_returns_raw_key_once_and_stores_hash_only(): void
    {
        $issued = $this->keys->issue($this->org, ApiKeyType::Test, 'CI pipeline');

        $raw = $issued['raw'];
        $key = $issued['key'];

        $this->assertStringStartsWith('cyk_test_', $raw);
        $this->assertMatchesRegularExpression('/^cyk_test_[A-Za-z0-9]{40}$/', $raw);

        // Persisted row must never contain the raw key.
        $fresh = \App\Models\ApiKey::findOrFail($key->id);
        $this->assertSame(hash('sha256', $raw), $fresh->key_hash);
        $this->assertNotSame($raw, $fresh->key_hash);

        $row = \DB::table('api_keys')->where('id', $key->id)->first();
        $serialized = json_encode((array) $row);
        $this->assertStringNotContainsString($raw, $serialized);

        // Prefix is the only publicly visible fragment.
        $this->assertSame(substr($raw, 0, 13), $fresh->key_prefix);
    }

    public function test_find_by_raw_resolves_only_the_exact_key(): void
    {
        $issued = $this->keys->issue($this->org, ApiKeyType::Test, 'Lookup');

        $found = $this->keys->findByRaw($issued['raw']);

        $this->assertNotNull($found);
        $this->assertSame($issued['key']->id, $found->id);

        $this->assertNull($this->keys->findByRaw('cyk_test_' . str_repeat('x', 40)));
        $this->assertNull($this->keys->findByRaw(''));
    }

    public function test_revoked_key_still_resolves_but_carries_revoked_at(): void
    {
        $issued = $this->keys->issue($this->org, ApiKeyType::Live, 'Revoke me');
        $this->keys->revoke($issued['key']);

        $fresh = \App\Models\ApiKey::findOrFail($issued['key']->id);

        $this->assertNotNull($fresh->revoked_at);
        $this->assertNotNull($this->keys->findByRaw($issued['raw']));
    }

    public function test_two_issues_never_share_a_hash(): void
    {
        $a = $this->keys->issue($this->org, ApiKeyType::Test, 'A');
        $b = $this->keys->issue($this->org, ApiKeyType::Test, 'B');

        $this->assertNotSame($a['raw'], $b['raw']);
        $this->assertNotSame($a['key']->key_hash, $b['key']->key_hash);
    }
}
