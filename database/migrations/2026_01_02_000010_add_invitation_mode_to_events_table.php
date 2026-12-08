<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('events', 'invitation_mode')) {
            Schema::table('events', function (Blueprint $table): void {
                $table->string('invitation_mode', 20)->default('standard')->after('theme_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('events', 'invitation_mode')) {
            Schema::table('events', function (Blueprint $table): void {
                $table->dropColumn('invitation_mode');
            });
        }
    }
};
