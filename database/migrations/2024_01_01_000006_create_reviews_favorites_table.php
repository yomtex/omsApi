<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('product_id');
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->uuid('order_id');
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->uuid('reviewer_id');
            $table->foreign('reviewer_id')->references('id')->on('users');
            $table->uuid('seller_id');
            $table->tinyInteger('rating')->unsigned();
            $table->text('review_text')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'reviewer_id']);
            $table->index('product_id');
        });

        Schema::create('seller_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('seller_id');
            $table->foreign('seller_id')->references('id')->on('users');
            $table->uuid('reviewer_id');
            $table->foreign('reviewer_id')->references('id')->on('users');
            $table->tinyInteger('rating')->unsigned();
            $table->text('review_text')->nullable();
            $table->timestamps();

            $table->index('seller_id');
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->string('product_id', 36);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'product_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('seller_reviews');
        Schema::dropIfExists('product_reviews');
    }
};
