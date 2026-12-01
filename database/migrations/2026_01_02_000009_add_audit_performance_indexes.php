<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->index(['event_id', 'first_opened_at'], 'guests_event_first_opened_idx');
            $table->index(['event_id', 'link_sent_at'], 'guests_event_link_sent_idx');
            $table->index(['event_id', 'name'], 'guests_event_name_idx');
        });

        Schema::table('wishes', function (Blueprint $table) {
            $table->index(['event_id', 'is_visible', 'is_pinned', 'id'], 'wishes_public_feed_idx');
        });
    }

    public function down(): void
    {
        Schema::table('wishes', function (Blueprint $table) {
            $table->dropIndex('wishes_public_feed_idx');
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->dropIndex('guests_event_first_opened_idx');
            $table->dropIndex('guests_event_link_sent_idx');
            $table->dropIndex('guests_event_name_idx');
        });
    }
};
