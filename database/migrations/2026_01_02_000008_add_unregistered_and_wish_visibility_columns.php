<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->boolean('is_unregistered')->default(false)->after('category');
            $table->index(['event_id', 'is_unregistered'], 'guests_event_unregistered_idx');
        });

        Schema::table('wishes', function (Blueprint $table) {
            $table->boolean('is_visible')->default(true)->after('is_approved');
            $table->index(['event_id', 'is_visible'], 'wishes_event_visible_idx');
        });

        DB::table('wishes')->update([
            'is_visible' => DB::raw('is_approved'),
        ]);
    }

    public function down(): void
    {
        Schema::table('wishes', function (Blueprint $table) {
            $table->dropIndex('wishes_event_visible_idx');
            $table->dropColumn('is_visible');
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->dropIndex('guests_event_unregistered_idx');
            $table->dropColumn('is_unregistered');
        });
    }
};
