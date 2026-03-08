<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->uuid('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('image_hashes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('hash', 128);
            $table->text('image_url');
            $table->uuid('product_id')->nullable();
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
            $table->uuid('uploaded_by');
            $table->timestamp('created_at')->useCurrent();

            $table->index('hash');
            $table->index('uploaded_by');
        });

        Schema::create('image_metadata', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->text('image_url');
            $table->uuid('product_id')->nullable();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->uuid('uploaded_by');
            $table->boolean('has_exif')->default(false);
            $table->json('exif_data')->nullable();
            $table->integer('resolution_width')->nullable();
            $table->integer('resolution_height')->nullable();
            $table->integer('file_size_bytes')->nullable();
            $table->boolean('is_flagged')->default(false);
            $table->text('flag_reason')->nullable();
            $table->uuid('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('is_flagged');
        });

        Schema::create('product_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('product_id');
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->uuid('seller_id');
            $table->string('document_name');
            $table->string('document_type', 100);
            $table->text('document_url');
            $table->boolean('is_verified')->default(false);
            $table->uuid('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('product_id');
        });

        Schema::create('product_qna', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('product_id');
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->uuid('seller_id');
            $table->text('question');
            $table->text('answer');
            $table->boolean('is_ai_generated')->default(false);
            $table->boolean('is_verified_by_seller')->default(false);
            $table->boolean('is_approved')->default(false);
            $table->uuid('approved_by')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index('product_id');
            $table->index('is_approved');
        });

        Schema::create('search_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->string('query');
            $table->json('filters')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_history');
        Schema::dropIfExists('product_qna');
        Schema::dropIfExists('product_documents');
        Schema::dropIfExists('image_metadata');
        Schema::dropIfExists('image_hashes');
        Schema::dropIfExists('admin_settings');
    }
};
