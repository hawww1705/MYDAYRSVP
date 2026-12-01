<?php

namespace App\Jobs;

use App\Models\Event;
use App\Models\Guest;
use App\Services\GoogleSheetsSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncGuestToGoogleSheetJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $guestId,
    ) {}

    public function handle(GoogleSheetsSyncService $syncService): void
    {
        $guest = Guest::withoutGlobalScopes()->find($this->guestId);
        if ($guest === null) {
            return;
        }

        $event = Event::withoutGlobalScopes()
            ->with('organization')
            ->find($guest->event_id);

        if ($event === null || ! $event->sheets_enabled || blank($event->sheets_spreadsheet_id)) {
            return;
        }

        try {
            $syncService->syncGuest($event, $guest);
        } catch (\Throwable $e) {
            Log::warning('Sinkronisasi Google Sheets per tamu gagal', [
                'event_id' => $event->id,
                'guest_id' => $guest->id,
                'error' => $e->getMessage(),
            ]);

            $syncService->recordFailure($event, $e->getMessage());
        }
    }
}
