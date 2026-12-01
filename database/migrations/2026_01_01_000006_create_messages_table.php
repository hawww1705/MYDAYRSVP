<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 10)->index();
            $table->string('wa_message_id')->nullable()->unique();
            $table->string('type', 50);
            $table->json('body');
            $table->string('status', 30)->default('queued')->index();
            $table->string('error_code')->nullable();
            $table->string('pricing_category', 50)->nullable();
            $table->boolean('billable')->default(false);
            $table->decimal('meta_cost', 12, 2)->nullable();
            $table->decimal('price_charged', 12, 2)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'guest_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
