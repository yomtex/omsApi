<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seller_plans', function (Blueprint $table) {
            // How many listings this plan allows per month
            $table->integer('monthly_listings_limit')->default(0)->after('listings_used')
                ->comment('0 = unlimited for enterprise, otherwise capped per month');

            // How many listings used this current month
            $table->integer('monthly_listings_used')->default(0)->after('monthly_listings_limit');

            // When the monthly counter last reset (start of current billing month)
            $table->timestamp('monthly_reset_at')->nullable()->after('monthly_listings_used');

            // How many Q&A generations allowed per plan lifecycle
            $table->integer('max_qna_generations')->default(0)->after('monthly_reset_at')
                ->comment('Total Q&A generation calls allowed for this plan');

            // How many Q&A generations have been used
            $table->integer('qna_generations_used')->default(0)->after('max_qna_generations');
        });
    }

    public function down(): void
    {
        Schema::table('seller_plans', function (Blueprint $table) {
            $table->dropColumn([
                'monthly_listings_limit',
                'monthly_listings_used',
                'monthly_reset_at',
                'max_qna_generations',
                'qna_generations_used',
            ]);
        });
    }
};