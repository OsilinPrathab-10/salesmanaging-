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
        Schema::create('policy_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->longText('content');
            $table->text('meta_description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('last_updated_by')->nullable();
            $table->timestamps();

            $table->foreign('last_updated_by')->references('id')->on('users')->onDelete('set null');
        });

        // Insert default pages
        DB::table('policy_pages')->insert([
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'content' => '<h1>Privacy Policy</h1><p>Last Updated: ' . date('F d, Y') . '</p><h2>1. Introduction</h2><p>Welcome to Lead App. We respect your privacy and are committed to protecting your personal data.</p>',
                'meta_description' => 'Privacy Policy for Lead App - Learn how we collect, use, and protect your data',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'slug' => 'terms-and-conditions',
                'title' => 'Terms and Conditions',
                'content' => '<h1>Terms and Conditions</h1><p>Last Updated: ' . date('F d, Y') . '</p><h2>1. Acceptance of Terms</h2><p>By using Lead App, you agree to these terms and conditions.</p>',
                'meta_description' => 'Terms and Conditions for Lead App - User agreement and service terms',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'slug' => 'data-deletion',
                'title' => 'User Data Deletion',
                'content' => '<h1>User Data Deletion Request</h1><p>Request deletion of your data from Lead App.</p><h2>How to Request</h2><p>Send an email to privacy@leadapp.com with your account details.</p>',
                'meta_description' => 'Request deletion of your data from Lead App',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('policy_pages');
    }
};
