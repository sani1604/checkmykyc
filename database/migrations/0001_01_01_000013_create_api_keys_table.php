<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('key_prefix', 24);          // shown in UI, e.g. cyk_test_abc1
            $table->string('key_hash', 64)->unique();  // sha256 of raw key - never store raw
            $table->string('type')->default('test');   // test|live
            $table->json('permissions')->nullable();   // allowed api_service ids, null = all
            $table->json('ip_whitelist')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_keys');
    }
};
