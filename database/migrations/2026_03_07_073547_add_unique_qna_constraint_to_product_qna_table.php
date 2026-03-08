<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('product_qna', function (Blueprint $table) {
            // Prevents exact duplicate question on same product
            $table->unique(['product_id', 'question'], 'unique_product_question');
        });
    }

    public function down(): void
    {
        Schema::table('product_qna', function (Blueprint $table) {
            $table->dropUnique('unique_product_question');
        });
    }
};
