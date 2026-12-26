<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Anonymous website analytics: no user id, no IP address.
        Schema::create('visit_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('visit_id');
            $table->string('path', 191);
            $table->string('section', 120)->nullable(); // null = the whole page
            $table->unsignedSmallInteger('seconds');
            $table->boolean('is_view')->default(false);
            $table->char('country', 2)->nullable();
            $table->string('device', 10);
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_events');
    }
};
