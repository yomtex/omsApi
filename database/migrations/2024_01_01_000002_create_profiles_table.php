<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->unique();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->string('full_name')->nullable();
            $table->text('avatar_url')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('location')->nullable();
            $table->boolean('is_seller')->default(false);
            $table->string('user_type', 20)->default('buyer');
            $table->boolean('is_suspended')->default(false);
            $table->boolean('is_blocked')->default(false);
            $table->text('suspended_reason')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('blocked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
