<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rsvp_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained('guests')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 30)->default('guest_web');
            $table->string('from_rsvp_status', 20)->nullable();
            $table->string('to_rsvp_status', 20)->nullable();
            $table->unsignedInteger('from_pax_confirmed')->nullable();
            $table->unsignedInteger('to_pax_confirmed')->nullable();
            $table->text('note')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'event_id', 'guest_id'], 'rsvp_logs_org_event_guest_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rsvp_logs');
    }
};
