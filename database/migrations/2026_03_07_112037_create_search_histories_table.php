<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('search_histories', function (Blueprint $table) {
            $table->string('user_id', 36)->after('id');
            $table->string('query', 500)->after('user_id');
            $table->unsignedInteger('results_count')->default(0)->after('query');

            // Indexes for common query patterns
            $table->index('user_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('search_histories', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropIndex(['created_at']);
            $table->dropColumn(['user_id', 'query', 'results_count']);
        });
    }
};