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
        // First Operation: Rename Columns (Only if old columns exist)
        if (Schema::hasColumn('revenues', 'user_id')) {
            Schema::table('revenues', function (Blueprint $table) {
                $table->renameColumn('user_id', 'submitted_by');
            });
        }
        if (Schema::hasColumn('revenues', 'amount')) {
            Schema::table('revenues', function (Blueprint $table) {
                $table->renameColumn('amount', 'proposed_amount');
            });
        }

        // Second Operation: Add New Columns (Only if they don't exist)
        Schema::table('revenues', function (Blueprint $table) {
            if (!Schema::hasColumn('revenues', 'final_amount')) {
                $table->decimal('final_amount', 15, 2)->nullable()->after('proposed_amount');
            }
            if (!Schema::hasColumn('revenues', 'approved_by')) {
                $table->unsignedBigInteger('approved_by')->nullable()->after('submitted_by');
                $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            }
            if (!Schema::hasColumn('revenues', 'status')) {
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->after('final_amount');
            }
            if (!Schema::hasColumn('revenues', 'remarks')) {
                $table->text('remarks')->nullable()->after('status');
            }
            if (!Schema::hasColumn('revenues', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('updated_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('revenues', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['final_amount', 'approved_by', 'status', 'remarks', 'approved_at']);
        });

        Schema::table('revenues', function (Blueprint $table) {
            $table->renameColumn('submitted_by', 'user_id');
            $table->renameColumn('proposed_amount', 'amount');
        });
    }
};
