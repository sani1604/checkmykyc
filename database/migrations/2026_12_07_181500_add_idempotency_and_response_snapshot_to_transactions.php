<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            // Gateway response snapshot — enables Idempotency-Key replay of the original result (PRD §9).
            $table->json('response_snapshot')->nullable()->after('attempts');
            $table->unsignedSmallInteger('response_http_status')->nullable()->after('response_snapshot');
            // PRD §6.9: same idempotency_key never charges twice — UNIQUE constraint backs the app-level guard.
            $table->unique('idempotency_key');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn(['response_snapshot', 'response_http_status']);
        });
    }
};
