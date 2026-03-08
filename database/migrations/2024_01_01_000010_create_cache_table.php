<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Required by tymon/jwt-auth when using database blacklist driver.
 * Only needed if JWT_BLACKLIST_ENABLED=true and CACHE_DRIVER=database.
 * Otherwise the package uses the cache driver directly.
 */
return new class extends Migration
{
    public function up(): void
    {
        // JWT tokens are blacklisted via cache (Redis/file) by default.
        // This migration creates a cache table for database driver fallback.
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
    }
};
