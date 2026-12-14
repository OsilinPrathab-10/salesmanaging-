<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // Add product_id column after interested_product
            $table->unsignedBigInteger('product_id')->nullable()->after('interested_product');

            // Add foreign key constraint
            $table->foreign('product_id')->references('id')->on('products')->onDelete('set null');

            // Add index for performance
            $table->index('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // Drop foreign key and index first
            $table->dropForeign(['product_id']);
            $table->dropIndex(['product_id']);

            // Drop column
            $table->dropColumn('product_id');
        });
    }
};
