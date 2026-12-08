<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('scope');            // default|category|api|customer_group|customer
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->foreignId('api_service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('mode')->default('fixed_price'); // fixed_price|fixed_markup|percent_markup
            $table->decimal('value', 12, 4)->default(0);
            $table->unsignedInteger('priority')->default(100);
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_to')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_rules');
    }
};
