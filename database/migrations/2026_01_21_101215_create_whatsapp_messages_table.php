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
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            
            $table->enum('message_type', ['text', 'image', 'document', 'template', 'audio', 'video']);
            $table->enum('direction', ['incoming', 'outgoing']);
            
            $table->text('message_content')->nullable();
            $table->string('media_url')->nullable();
            $table->string('whatsapp_message_id')->nullable()->unique();
            
            $table->enum('status', ['sent', 'delivered', 'read', 'failed'])->default('sent');
            
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            
            $table->timestamps();
            
            $table->index('lead_id');
            $table->index('user_id');
            $table->index('direction');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};
