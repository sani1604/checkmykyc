<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('public_request_id')->unique(); // uuid as_req_...
            $table->foreignId('organisation_id')->constrained();
            $table->foreignId('api_key_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('api_service_id')->constrained();
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('mapping_id')->nullable();
            $table->string('status')->default('unknown');
            $table->boolean('billable')->default(false);
            $table->decimal('provider_cost', 12, 4)->default(0);
            $table->decimal('customer_price', 12, 4)->default(0);
            $table->decimal('tax_amount', 12, 4)->default(0);
            $table->decimal('margin', 12, 4)->default(0);
            $table->json('pricing_snapshot')->nullable();
            $table->unsignedBigInteger('wallet_debit_id')->nullable();
            $table->string('refund_status')->nullable();
            $table->string('idempotency_key')->nullable()->index();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->unsignedInteger('provider_latency_ms')->nullable();
            $table->unsignedInteger('failover_count')->default(0);
            $table->json('attempts')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->text('reason')->nullable();
            $table->string('status')->default('pending'); // pending|approved|rejected|processed
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('transactions');
    }
};
