<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('themes', function (Blueprint $table) {
            $table->boolean('is_preset')->default(false)->after('is_active')->index();
        });

        Schema::table('events', function (Blueprint $table) {
            $table->boolean('allow_rsvp_without_code')->default(false)->after('pax_rule');
            $table->boolean('wish_moderation')->default(false)->after('allow_rsvp_without_code');
            $table->json('sections')->nullable()->after('content');
            $table->boolean('sheets_enabled')->default(false)->after('google_sheet_tab');
            $table->string('sheets_spreadsheet_id')->nullable()->after('sheets_enabled');
        });

        Schema::table('media', function (Blueprint $table) {
            $table->string('type', 20)->default('image')->after('event_id');
            $table->string('section_key', 50)->nullable()->after('collection');
            $table->string('title')->nullable()->after('file_size');
            $table->json('responsive_paths')->nullable()->after('file_path');
        });

        // Ubah guests.phone menjadi nullable (no_wa opsional saat import) & tambah kolom tracking link
        Schema::table('guests', function (Blueprint $table) {
            $table->string('phone', 32)->nullable()->change();
            $table->string('rsvp_source', 20)->nullable()->after('responded_at');
            $table->timestamp('link_sent_at')->nullable()->after('rsvp_source')->index();
            $table->timestamp('first_opened_at')->nullable()->after('link_sent_at');
            $table->timestamp('last_opened_at')->nullable()->after('first_opened_at');
        });

        // Backfill access_code ke 12 karakter bila ada yang < 12 karakter
        DB::table('guests')->orderBy('id')->chunk(200, function ($guests): void {
            foreach ($guests as $guest) {
                $updates = [];
                if (strlen((string) $guest->access_code) < 12) {
                    $updates['access_code'] = strtoupper(Str::random(12));
                }
                if ($guest->opened_at !== null && $guest->first_opened_at === null) {
                    $updates['first_opened_at'] = $guest->opened_at;
                    $updates['last_opened_at'] = $guest->opened_at;
                }
                if (count($updates) > 0) {
                    DB::table('guests')->where('id', $guest->id)->update($updates);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->dropIndex(['link_sent_at']);
            $table->dropColumn([
                'rsvp_source',
                'link_sent_at',
                'first_opened_at',
                'last_opened_at',
            ]);
        });

        Schema::table('media', function (Blueprint $table) {
            $table->dropColumn([
                'type',
                'section_key',
                'title',
                'responsive_paths',
            ]);
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn([
                'allow_rsvp_without_code',
                'wish_moderation',
                'sections',
                'sheets_enabled',
                'sheets_spreadsheet_id',
            ]);
        });

        Schema::table('themes', function (Blueprint $table) {
            $table->dropIndex(['is_preset']);
            $table->dropColumn('is_preset');
        });
    }
};
