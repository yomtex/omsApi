<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->unique();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->string('plan_type', 20)->default('basic')->comment('basic|standard|premium|enterprise');
            $table->integer('max_listings')->default(5);
            $table->integer('listings_used')->default(0);
            $table->boolean('can_upload_docs')->default(false);
            $table->integer('featured_listings')->default(0);
            $table->boolean('is_active')->default(true);
            $table->uuid('activated_by')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('seller_verifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->unique();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->boolean('phone_verified')->default(false);
            $table->boolean('email_verified')->default(false);
            $table->boolean('id_verified')->default(false);
            $table->boolean('business_verified')->default(false);
            $table->integer('total_sales')->default(0);
            $table->integer('trust_score')->default(0);
            $table->string('verification_level', 30)->default('basic');
            $table->json('badges')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('kyc_verifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->unique();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->boolean('email_verified')->default(false);
            $table->boolean('phone_verified')->default(false);
            $table->string('phone_number', 30)->nullable();
            $table->string('id_type', 30)->nullable()->comment('nin|bvn|passport|drivers_license');
            $table->string('id_number', 100)->nullable();
            $table->text('id_document_url')->nullable();
            $table->string('id_verification_status', 20)->default('pending')->comment('pending|approved|rejected|expired');
            $table->timestamp('id_verified_at')->nullable();
            $table->text('id_rejected_reason')->nullable();
            $table->text('selfie_url')->nullable();
            $table->text('address_proof_url')->nullable();
            $table->tinyInteger('kyc_level')->default(0);
            $table->uuid('verified_by')->nullable();
            $table->timestamps();
        });

        Schema::create('user_roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->string('role', 30)->comment('admin|moderator|user');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'role']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('kyc_verifications');
        Schema::dropIfExists('seller_verifications');
        Schema::dropIfExists('seller_plans');
    }
};
