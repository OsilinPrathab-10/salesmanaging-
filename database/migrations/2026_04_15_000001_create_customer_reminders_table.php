<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // sales user who set the reminder
            $table->date('reminder_date');                     // date to remind
            $table->decimal('amount', 12, 2)->nullable();      // amount/payment to collect
            $table->text('notes')->nullable();                 // reason / context
            $table->boolean('is_active')->default(true);       // soft disable without deleting
            $table->timestamp('whatsapp_sent_at')->nullable(); // track when WA notification was sent
            $table->timestamps();

            $table->index(['reminder_date', 'is_active', 'whatsapp_sent_at'], 'cr_date_active_wa_idx');
            $table->index(['customer_id', 'is_active'], 'cr_customer_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_reminders');
    }
};
