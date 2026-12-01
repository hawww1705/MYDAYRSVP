<?php

namespace App\Http\Controllers;

use App\Enums\RsvpStatus;
use App\Exports\EventGuestLinksExport;
use App\Exports\EventRsvpExport;
use App\Jobs\SyncAllGuestsToGoogleSheetJob;
use App\Models\Event;
use App\Services\GoogleSheetsSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EventReportController extends Controller
{
    public function exportRsvp(Request $request, Event $event): BinaryFileResponse
    {
        Gate::authorize('view', $event);

        $statusParam = $request->string('rsvp_status')->toString();
        $rsvpStatus = $statusParam !== '' ? RsvpStatus::tryFrom($statusParam) : null;

        return Excel::download(
            new EventRsvpExport($event, $rsvpStatus),
            "hasil-rsvp-{$event->slug}.xlsx"
        );
    }

    public function exportGuestLinks(Request $request, Event $event): BinaryFileResponse
    {
        Gate::authorize('view', $event);

        $statusParam = $request->string('rsvp_status')->toString();
        $rsvpStatus = $statusParam !== '' ? RsvpStatus::tryFrom($statusParam) : null;

        return Excel::download(
            new EventGuestLinksExport($event, $rsvpStatus),
            "daftar-tamu-link-{$event->slug}.xlsx"
        );
    }

    public function updateSheetsSettings(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $validated = $request->validate([
            'sheets_enabled' => ['boolean'],
            'sheets_spreadsheet_id' => ['nullable', 'string', 'max:255'],
            'google_sheet_tab' => ['nullable', 'string', 'max:100'],
            'google_sheets_credentials' => ['nullable', 'string', 'max:20000'],
        ]);

        if (filled($validated['google_sheets_credentials'] ?? null)) {
            $decoded = json_decode((string) $validated['google_sheets_credentials'], true);
            if (! is_array($decoded) || empty($decoded['client_email']) || empty($decoded['private_key'])) {
                return back()
                    ->withErrors(['google_sheets_credentials' => 'File JSON Service Account harus memiliki client_email dan private_key yang valid.'])
                    ->withInput();
            }

            $event->organization?->update([
                'google_sheets_credentials' => (string) $validated['google_sheets_credentials'],
            ]);
        }

        $spreadsheetId = trim((string) ($validated['sheets_spreadsheet_id'] ?? ''));
        $tabName = trim((string) ($validated['google_sheet_tab'] ?? ''));

        $event->update([
            'sheets_enabled' => $request->boolean('sheets_enabled'),
            'sheets_spreadsheet_id' => $spreadsheetId !== '' ? $spreadsheetId : null,
            'google_sheet_id' => $spreadsheetId !== '' ? $spreadsheetId : null,
            'google_sheet_tab' => $tabName !== '' ? $tabName : null,
        ]);

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Pengaturan sinkronisasi Google Sheets berhasil disimpan.');
    }

    public function testSheetsConnection(Event $event, GoogleSheetsSyncService $sheetsService): RedirectResponse
    {
        Gate::authorize('update', $event);

        $event->loadMissing('organization');
        $result = $sheetsService->testConnection($event);

        if ($result['ok']) {
            return redirect()
                ->route('events.show', $event)
                ->with('success', $result['message']);
        }

        return redirect()
            ->route('events.show', $event)
            ->with('error', $result['message']);
    }

    public function resyncSheets(Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        if (! $event->sheets_enabled || blank($event->sheets_spreadsheet_id)) {
            return redirect()
                ->route('events.show', $event)
                ->with('error', 'Aktifkan sinkronisasi Google Sheets dan isi Spreadsheet ID terlebih dahulu.');
        }

        SyncAllGuestsToGoogleSheetJob::dispatch($event->id);

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Sinkronisasi ulang seluruh tamu ke Google Sheets telah dimasukkan ke antrean.');
    }
}
