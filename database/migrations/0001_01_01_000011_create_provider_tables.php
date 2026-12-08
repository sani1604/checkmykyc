<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('providers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('website')->nullable();
            $table->text('description')->nullable();
            $table->string('auth_type')->default('api_key'); // api_key|bearer|oauth2|basic|custom_header|hmac
            $table->string('base_url');
            $table->string('environment')->default('sandbox'); // sandbox|live
            $table->text('credentials')->nullable();           // encrypted cast on model
            $table->string('status')->default('inactive');     // active|inactive
            $table->unsignedInteger('priority')->default(100);
            $table->string('health_status')->default('unknown'); // healthy|degraded|down|unknown
            $table->unsignedInteger('timeout_ms')->default(10000);
            $table->unsignedInteger('rate_limit_per_min')->default(60);
            $table->timestamp('last_health_check_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('provider_endpoints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();
            $table->foreignId('api_service_id')->constrained()->cascadeOnDelete();
            $table->string('endpoint_path');
            $table->string('method')->default('POST');
            $table->json('request_mapping')->nullable();
            $table->json('response_mapping')->nullable();
            $table->json('auth_overrides')->nullable();
            $table->unsignedInteger('timeout_ms')->nullable();
            $table->json('retry_config')->nullable();
            $table->decimal('cost_per_call', 12, 4)->default(0);
            $table->string('status')->default('active');
            $table->unsignedInteger('priority')->default(100);
            $table->boolean('failover_eligible')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_endpoints');
        Schema::dropIfExists('providers');
    }
};
