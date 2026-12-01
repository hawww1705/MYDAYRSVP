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
        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('theme_id')
                ->nullable()
                ->after('organization_id')
                ->constrained('themes')
                ->nullOnDelete();
            $table->string('groom_name')->nullable()->after('name');
            $table->string('bride_name')->nullable()->after('groom_name');
            $table->string('couple_title')->nullable()->after('bride_name');
            $table->dateTime('ceremony_date')->nullable()->after('event_date');
            $table->dateTime('reception_date')->nullable()->after('ceremony_date');
            $table->text('venue_address')->nullable()->after('venue');
            $table->string('maps_url', 500)->nullable()->after('venue_address');
            $table->boolean('is_published')->default(false)->after('pax_rule')->index();
            $table->json('theme_tokens')->nullable()->after('is_published');
            $table->json('content')->nullable()->after('theme_tokens');
            $table->string('google_sheet_id')->nullable()->after('content');
            $table->string('google_sheet_tab')->nullable()->after('google_sheet_id');
            $table->timestamp('last_sheet_synced_at')->nullable()->after('google_sheet_tab');
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->string('access_code', 32)->nullable()->after('phone');
            $table->text('guest_note')->nullable()->after('category');
            $table->timestamp('opened_at')->nullable()->after('rsvp_status');
            $table->unsignedInteger('open_count')->default(0)->after('opened_at');
        });

        // Isi access_code bagi baris tamu eksisting jika ada
        DB::table('guests')->whereNull('access_code')->orderBy('id')->chunk(200, function ($guests): void {
            foreach ($guests as $guest) {
                DB::table('guests')
                    ->where('id', $guest->id)
                    ->update(['access_code' => strtoupper(Str::random(10))]);
            }
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->string('access_code', 32)->nullable(false)->change();
            $table->unique(['event_id', 'access_code'], 'guests_event_access_code_unique');
            $table->index(['event_id', 'opened_at'], 'guests_event_opened_idx');
        });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->dropUnique('guests_event_access_code_unique');
            $table->dropIndex('guests_event_opened_idx');
            $table->dropColumn([
                'access_code',
                'guest_note',
                'opened_at',
                'open_count',
            ]);
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('theme_id');
            $table->dropIndex(['is_published']);
            $table->dropColumn([
                'groom_name',
                'bride_name',
                'couple_title',
                'ceremony_date',
                'reception_date',
                'venue_address',
                'maps_url',
                'is_published',
                'theme_tokens',
                'content',
                'google_sheet_id',
                'google_sheet_tab',
                'last_sheet_synced_at',
            ]);
        });
    }
};
