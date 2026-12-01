<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('import_batch_id')->nullable()->constrained('import_batches')->nullOnDelete();
            $table->string('name');
            $table->string('phone', 30);
            $table->unsignedInteger('pax_allocated')->default(1);
            $table->unsignedInteger('pax_confirmed')->nullable();
            $table->string('category', 100)->nullable();
            $table->string('rsvp_status', 20)->default('pending')->index();
            $table->string('conversation_state', 30)->default('not_sent')->index();
            $table->unsignedInteger('retry_count')->default(0);
            $table->boolean('needs_followup')->default(false);
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('last_inbound_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'phone']);
            $table->index(['organization_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guests');
    }
};
