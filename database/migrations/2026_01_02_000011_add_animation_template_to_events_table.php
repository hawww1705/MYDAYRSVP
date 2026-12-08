<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('events', 'animation_template')) {
            Schema::table('events', function (Blueprint $table): void {
                $table->string('animation_template', 40)->default('vintage-garden')->after('invitation_mode');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('events', 'animation_template')) {
            Schema::table('events', function (Blueprint $table): void {
                $table->dropColumn('animation_template');
            });
        }
    }
};
