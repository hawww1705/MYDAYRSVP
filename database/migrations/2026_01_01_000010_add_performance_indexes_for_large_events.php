<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->index(['event_id', 'rsvp_status'], 'guests_event_rsvp_status_idx');
            $table->index(['event_id', 'conversation_state'], 'guests_event_conv_state_idx');
            $table->index(['event_id', 'needs_followup'], 'guests_event_followup_idx');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->index(['organization_id', 'direction', 'status'], 'messages_org_dir_status_idx');
            $table->index(['guest_id', 'direction', 'status'], 'messages_guest_dir_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->dropIndex('guests_event_rsvp_status_idx');
            $table->dropIndex('guests_event_conv_state_idx');
            $table->dropIndex('guests_event_followup_idx');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_org_dir_status_idx');
            $table->dropIndex('messages_guest_dir_status_idx');
        });
    }
};
