<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 190);
            $table->string('phone', 40)->nullable();
            $table->string('topic', 160);
            $table->text('message')->nullable();
            $table->dateTime('starts_at'); // office local time
            // Holds the time while the booking is live, so the database refuses a double booking.
            $table->string('slot_key', 16)->nullable()->unique();
            $table->string('status', 20)->default('new');
            $table->text('notes')->nullable();
            $table->foreignId('handled_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['status', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
