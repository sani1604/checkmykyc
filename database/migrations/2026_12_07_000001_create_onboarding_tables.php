<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('onboarding_applications', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('client_name', 160);
            $table->string('client_type', 30); // company | llp | partnership | proprietorship
            $table->string('client_pan', 10);
            $table->string('gstin', 15)->nullable();
            $table->string('incorporation_no', 60)->nullable();
            $table->string('industry', 80)->nullable();
            $table->string('email', 160);
            $table->string('mobile', 20);
            $table->string('address_line', 255);
            $table->string('city', 80);
            $table->string('state', 80);
            $table->string('pincode', 10);

            $table->string('status', 20)->default('draft')->index();
            $table->unsignedTinyInteger('current_step')->default(1);

            $table->string('consent_name', 160)->nullable();
            $table->timestamp('consent_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();

            $table->timestamps();

            $table->index(['organisation_id', 'status']);
        });

        Schema::create('onboarding_directors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_application_id')->constrained('onboarding_applications')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('pan', 10);
            $table->date('dob');
            $table->string('nationality', 60)->default('Indian');
            $table->string('designation', 60)->default('Director');
            $table->decimal('shareholding_percent', 6, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('onboarding_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_application_id')->constrained('onboarding_applications')->cascadeOnDelete();
            $table->foreignId('onboarding_director_id')->nullable()->constrained('onboarding_directors')->cascadeOnDelete();
            $table->string('doc_type', 40)->index();
            $table->string('original_name', 255);
            $table->string('path', 500);
            $table->string('mime', 80);
            $table->unsignedInteger('size');
            $table->string('verification_status', 20)->default('pending');
            $table->string('notes', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('onboarding_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_application_id')->constrained('onboarding_applications')->cascadeOnDelete();
            $table->string('event', 60);
            $table->text('notes')->nullable();
            $table->string('actor_type', 20)->default('user'); // user | admin | system
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onboarding_events');
        Schema::dropIfExists('onboarding_documents');
        Schema::dropIfExists('onboarding_directors');
        Schema::dropIfExists('onboarding_applications');
    }
};
