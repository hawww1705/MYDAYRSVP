<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 50);
            $table->string('from_rsvp_status', 20)->nullable();
            $table->string('to_rsvp_status', 20)->nullable();
            $table->unsignedInteger('from_pax_confirmed')->nullable();
            $table->unsignedInteger('to_pax_confirmed')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'guest_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_logs');
    }
};
