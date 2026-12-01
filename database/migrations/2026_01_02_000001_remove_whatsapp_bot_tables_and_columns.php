<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('guest_logs');

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropIndex('organizations_phone_number_id_index');
            $table->dropColumn([
                'price_per_message',
                'wa_driver',
                'phone_number_id',
                'waba_id',
                'access_token',
                'app_secret',
                'verify_token',
            ]);
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('name');
            $table->string('logo_path')->nullable()->after('slug');
            $table->text('google_sheets_credentials')->nullable()->after('logo_path');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn([
                'template_name',
                'bot_messages',
            ]);
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->dropIndex('guests_conversation_state_index');
            $table->dropIndex('guests_event_conv_state_idx');
            $table->dropIndex('guests_event_followup_idx');
            $table->dropColumn([
                'conversation_state',
                'retry_count',
                'needs_followup',
                'invited_at',
                'last_inbound_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn([
                'slug',
                'logo_path',
                'google_sheets_credentials',
            ]);
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->decimal('price_per_message', 12, 2)->default(750)->after('name');
            $table->string('wa_driver', 20)->default('fake')->after('price_per_message');
            $table->string('phone_number_id')->nullable()->index()->after('wa_driver');
            $table->string('waba_id')->nullable()->after('phone_number_id');
            $table->text('access_token')->nullable()->after('waba_id');
            $table->text('app_secret')->nullable()->after('access_token');
            $table->text('verify_token')->nullable()->after('app_secret');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->string('template_name')->nullable()->after('venue');
            $table->json('bot_messages')->nullable()->after('pax_rule');
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->string('conversation_state', 30)->default('not_sent')->index()->after('rsvp_status');
            $table->unsignedInteger('retry_count')->default(0)->after('conversation_state');
            $table->boolean('needs_followup')->default(false)->after('retry_count');
            $table->timestamp('invited_at')->nullable()->after('needs_followup');
            $table->timestamp('last_inbound_at')->nullable()->after('responded_at');

            $table->index(['event_id', 'conversation_state'], 'guests_event_conv_state_idx');
            $table->index(['event_id', 'needs_followup'], 'guests_event_followup_idx');
        });
    }
};
