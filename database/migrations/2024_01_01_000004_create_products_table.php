<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('seller_id');
            $table->foreign('seller_id')->references('id')->on('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category', 100);
            $table->string('subcategory', 100)->nullable();
            $table->decimal('price', 14, 2);
            $table->string('condition', 10)->default('used')->comment('new|used');
            $table->string('location')->nullable();
            $table->json('images')->nullable()->comment('Array of image URLs');
            $table->json('features')->nullable()->comment('Array of feature strings');
            $table->string('status', 20)->default('active')->comment('active|sold|inactive');
            $table->string('approval_status', 20)->default('pending')->comment('pending|approved|rejected');
            $table->unsignedInteger('views')->default(0);
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index('seller_id');
            $table->index('category');
            $table->index('status');
            $table->index('approval_status');
            $table->index('price');
            $table->fullText(['title', 'description']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
