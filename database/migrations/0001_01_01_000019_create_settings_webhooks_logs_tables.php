<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->default('general');
            $table->timestamps();
        });

        Schema::create('webhooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->string('url');
            $table->string('secret');
            $table->json('events')->nullable();
            $table->string('status')->default('active');
            $table->unsignedInteger('failure_count')->default(0);
            $table->timestamp('last_delivery_at')->nullable();
            $table->timestamps();
        });

        Schema::create('api_logs', function (Blueprint $table) {
            $table->id();
            $table->string('request_id')->index();
            $table->unsignedBigInteger('organisation_id')->nullable()->index();
            $table->unsignedBigInteger('api_service_id')->nullable()->index();
            $table->unsignedBigInteger('provider_id')->nullable()->index();
            $table->string('status')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->json('request_body')->nullable();  // redacted
            $table->json('response_body')->nullable(); // redacted
            $table->string('error_code')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['created_at', 'organisation_id', 'api_service_id', 'provider_id', 'status'], 'api_logs_composite_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_logs');
        Schema::dropIfExists('webhooks');
        Schema::dropIfExists('settings');
    }
};
