<?php

namespace App\Http\Controllers;

use App\Exports\GuestImportTemplateExport;
use App\Exports\ImportFailedRowsExport;
use App\Http\Requests\ImportGuestPreviewRequest;
use App\Models\Event;
use App\Models\ImportBatch;
use App\Services\GuestImportPreviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GuestImportController extends Controller
{
    public function __construct(
        private readonly GuestImportPreviewService $previewService,
    ) {}

    public function index(Event $event): View
    {
        Gate::authorize('viewAny', [ImportBatch::class, $event]);

        $batches = ImportBatch::query()
            ->where('event_id', $event->id)
            ->latest('id')
            ->paginate(10);

        return view('imports.index', [
            'event' => $event,
            'batches' => $batches,
        ]);
    }

    public function template(Event $event): BinaryFileResponse
    {
        Gate::authorize('create', [ImportBatch::class, $event]);

        return Excel::download(new GuestImportTemplateExport, 'template-import-tamu.xlsx');
    }

    public function preview(ImportGuestPreviewRequest $request, Event $event): View
    {
        $preview = $this->previewService->buildPreview(
            $event,
            $request->file('file'),
            (int) $request->user()->id,
        );

        return view('imports.preview', [
            'event' => $event,
            'preview' => $preview,
        ]);
    }

    public function downloadPreviewErrors(Request $request, Event $event, string $token): BinaryFileResponse
    {
        Gate::authorize('create', [ImportBatch::class, $event]);

        $preview = $this->previewService->getPreview($token, $event->id, (int) $request->user()->id);
        abort_if($preview === null, 404, 'Data preview sudah kedaluwarsa.');

        $failedRows = $preview['failed_rows'] ?? [];
        abort_if(count($failedRows) === 0, 404, 'Tidak ada baris gagal pada preview ini.');

        return Excel::download(
            new ImportFailedRowsExport($failedRows),
            "laporan-baris-gagal-preview-{$event->slug}.xlsx"
        );
    }

    public function confirm(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('create', [ImportBatch::class, $event]);

        $validated = $request->validate([
            'preview_token' => ['required', 'string'],
        ]);

        $batch = $this->previewService->confirmPreview(
            $event,
            $validated['preview_token'],
            (int) $request->user()->id,
        );

        $message = "Import selesai: {$batch->success_rows} tamu berhasil ditambahkan";
        if ($batch->failed_rows > 0) {
            $message .= ", {$batch->failed_rows} baris ditolak (lihat riwayat untuk unduh laporan).";
        } else {
            $message .= '.';
        }

        return redirect()
            ->route('events.imports.index', $event)
            ->with('success', $message)
            ->with('last_batch_id', $batch->id);
    }

    public function failedReport(Event $event, ImportBatch $importBatch): BinaryFileResponse
    {
        Gate::authorize('downloadFailedReport', $importBatch);

        $failedRows = $importBatch->errors ?? [];
        abort_if(count($failedRows) === 0, 404, 'Tidak ada baris gagal pada batch import ini.');

        return Excel::download(
            new ImportFailedRowsExport($failedRows),
            "laporan-gagal-batch-{$importBatch->id}.xlsx"
        );
    }
}
