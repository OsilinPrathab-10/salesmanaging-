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
        Schema::create('meta_form_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('form_id')->comment('Meta Lead Form ID');
            $table->string('form_name')->nullable();

            // Field Mapping
            $table->string('meta_field_name')->comment('Field name from Meta form');
            $table->string('lead_field_name')->comment('Corresponding field in leads table');

            // Transformation (optional, for future use)
            $table->string('transformation')->nullable()->comment('Transformation rule (e.g., lowercase, uppercase)');
            $table->text('default_value')->nullable();

            $table->boolean('is_required')->default(false);

            $table->timestamps();

            $table->index('form_id');
            $table->unique(['form_id', 'meta_field_name'], 'unique_form_field_mapping');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meta_form_mappings');
    }
};
