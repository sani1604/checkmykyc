<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_api_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();
            $table->foreignId('provider_endpoint_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('active');       // active|disabled
            $table->unsignedInteger('priority')->default(100); // lower = preferred
            $table->unsignedInteger('weight')->default(1);
            $table->decimal('cost_per_call', 12, 4)->default(0);
            $table->string('routing_mode')->default('priority'); // priority|manual|weighted|cost_based|failover
            $table->timestamps();
            $table->unique(['api_service_id', 'provider_id']);
        });

        Schema::create('routing_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_service_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('mode')->default('priority'); // priority|manual|weighted|cost_based
            $table->unsignedBigInteger('primary_mapping_id')->nullable();
            $table->unsignedBigInteger('manual_mapping_id')->nullable();
            $table->boolean('auto_failover')->default(true);
            $table->unsignedInteger('max_retries')->default(2);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('routing_config_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_service_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('config_json');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routing_config_versions');
        Schema::dropIfExists('routing_configs');
        Schema::dropIfExists('provider_api_mappings');
    }
};
