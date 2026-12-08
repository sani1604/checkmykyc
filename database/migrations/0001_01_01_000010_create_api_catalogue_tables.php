<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('api_services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('category_id')->constrained('api_categories')->cascadeOnDelete();
            $table->string('endpoint');                 // e.g. /v1/kyc/pan/verify
            $table->string('method')->default('POST');  // GET|POST
            $table->json('request_schema')->nullable();
            $table->json('response_schema')->nullable();
            $table->json('validation_rules')->nullable();
            $table->string('status')->default('enabled'); // enabled|disabled
            $table->decimal('base_price', 12, 4)->default(0);
            $table->string('version')->default('1.0');
            $table->text('documentation')->nullable();
            $table->boolean('is_billable_on_failure')->default(false);
            $table->boolean('idempotency_required')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_services');
        Schema::dropIfExists('api_categories');
    }
};
