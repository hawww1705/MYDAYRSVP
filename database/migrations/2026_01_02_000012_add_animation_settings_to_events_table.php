<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('events', 'animation_settings')) {
            Schema::table('events', function (Blueprint $table): void {
                $table->json('animation_settings')->nullable()->after('animation_template');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('events', 'animation_settings')) {
            Schema::table('events', function (Blueprint $table): void {
                $table->dropColumn('animation_settings');
            });
        }
    }
};
