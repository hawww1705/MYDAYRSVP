<?php

namespace App\Jobs;

use App\Models\Event;
use App\Services\GoogleSheetsSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncAllGuestsToGoogleSheetJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public readonly int $eventId,
    ) {}

    public function handle(GoogleSheetsSyncService $syncService): void
    {
        $event = Event::withoutGlobalScopes()
            ->with('organization')
            ->find($this->eventId);

        if ($event === null || ! $event->sheets_enabled || blank($event->sheets_spreadsheet_id)) {
            return;
        }

        try {
            $syncService->syncAllGuests($event);
        } catch (\Throwable $e) {
            Log::warning('Sinkronisasi ulang Google Sheets gagal', [
                'event_id' => $event->id,
                'error' => $e->getMessage(),
            ]);

            $syncService->recordFailure($event, $e->getMessage());
        }
    }
}
