<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventEditorController;
use App\Http\Controllers\EventReportController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\GuestImportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicInvitationController;
use App\Http\Controllers\TenantSwitchController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\WishModerationController;
use Illuminate\Support\Facades\Route;

// Halaman undangan pernikahan digital publik + form RSVP
Route::get('/i/{slug}', [PublicInvitationController::class, 'show'])
    ->name('invitations.show');
Route::post('/i/{slug}/rsvp', [PublicInvitationController::class, 'submitRsvp'])
    ->middleware('throttle:public-rsvp')
    ->name('invitations.rsvp');
Route::get('/i/{slug}/calendar.ics', [PublicInvitationController::class, 'calendar'])
    ->name('invitations.calendar');

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/tenant/switch', TenantSwitchController::class)->name('tenant.switch');

    // Pustaka Tema EO (CSS design tokens)
    Route::get('/themes', [ThemeController::class, 'index'])->name('themes.index');
    Route::post('/themes', [ThemeController::class, 'store'])->name('themes.store');
    Route::post('/themes/{theme}/duplicate', [ThemeController::class, 'duplicate'])->name('themes.duplicate');
    Route::delete('/themes/{theme}', [ThemeController::class, 'destroy'])->name('themes.destroy');

    Route::resource('events', EventController::class);

    Route::get('/events/{event}/exports/rsvp', [EventReportController::class, 'exportRsvp'])
        ->middleware('throttle:heavy-actions')
        ->name('events.exports.rsvp');
    Route::get('/events/{event}/exports/guest-links', [EventReportController::class, 'exportGuestLinks'])
        ->middleware('throttle:heavy-actions')
        ->name('events.exports.guest-links');
    Route::patch('/events/{event}/reminder-template', [EventController::class, 'updateReminderTemplate'])
        ->name('events.reminder-template.update');
    Route::patch('/events/{event}/sheets-settings', [EventReportController::class, 'updateSheetsSettings'])
        ->name('events.sheets.update');
    Route::post('/events/{event}/sheets-test', [EventReportController::class, 'testSheetsConnection'])
        ->middleware('throttle:heavy-actions')
        ->name('events.sheets.test');
    Route::post('/events/{event}/sheets-resync', [EventReportController::class, 'resyncSheets'])
        ->middleware('throttle:heavy-actions')
        ->name('events.sheets.resync');

    Route::scopeBindings()->group(function () {
        // Editor Konten, Tema & Media per Event
        Route::get('/events/{event}/editor', [EventEditorController::class, 'show'])
            ->name('events.editor.show');
        Route::patch('/events/{event}/editor/content', [EventEditorController::class, 'updateContent'])
            ->name('events.editor.content');
        Route::patch('/events/{event}/editor/theme', [EventEditorController::class, 'updateTheme'])
            ->name('events.editor.theme');
        Route::post('/events/{event}/media', [EventEditorController::class, 'uploadMedia'])
            ->middleware('throttle:heavy-actions')
            ->name('events.media.store');
        Route::patch('/events/{event}/media/reorder', [EventEditorController::class, 'reorderMedia'])
            ->name('events.media.reorder');
        Route::patch('/events/{event}/media/{media}', [EventEditorController::class, 'updateMedia'])
            ->name('events.media.update');
        Route::delete('/events/{event}/media/{media}', [EventEditorController::class, 'destroyMedia'])
            ->name('events.media.destroy');

        // Moderasi Ucapan Tamu
        Route::get('/events/{event}/wishes', [WishModerationController::class, 'index'])
            ->name('events.wishes.index');
        Route::patch('/events/{event}/wishes/{wish}/toggle-visibility', [WishModerationController::class, 'toggleVisibility'])
            ->name('events.wishes.toggle-visibility');
        Route::patch('/events/{event}/wishes/{wish}/toggle-pin', [WishModerationController::class, 'togglePin'])
            ->name('events.wishes.toggle-pin');
        Route::delete('/events/{event}/wishes/{wish}', [WishModerationController::class, 'destroy'])
            ->name('events.wishes.destroy');

        // Daftar Tamu & Link Undangan per Tamu
        Route::get('/events/{event}/guests', [GuestController::class, 'index'])
            ->name('events.guests.index');
        Route::get('/events/{event}/guests/bulk-messages', [GuestController::class, 'bulkMessages'])
            ->name('events.guests.bulk-messages');
        Route::post('/events/{event}/guests', [GuestController::class, 'store'])
            ->name('events.guests.store');
        Route::patch('/events/{event}/whatsapp-template', [GuestController::class, 'updateWhatsappTemplate'])
            ->name('events.whatsapp-template.update');
        Route::get('/events/{event}/guests/{guest}', [GuestController::class, 'show'])
            ->name('events.guests.show');
        Route::patch('/events/{event}/guests/{guest}', [GuestController::class, 'update'])
            ->name('events.guests.update');
        Route::patch('/events/{event}/guests/{guest}/override-status', [GuestController::class, 'overrideStatus'])
            ->name('events.guests.override-status');
        Route::post('/events/{event}/guests/{guest}/regenerate-code', [GuestController::class, 'regenerateCode'])
            ->name('events.guests.regenerate-code');
        Route::patch('/events/{event}/guests/{guest}/mark-sent', [GuestController::class, 'markSent'])
            ->name('events.guests.mark-sent');
        Route::delete('/events/{event}/guests/{guest}', [GuestController::class, 'destroy'])
            ->name('events.guests.destroy');

        // Import Excel
        Route::get('/events/{event}/imports', [GuestImportController::class, 'index'])
            ->name('events.imports.index');
        Route::get('/events/{event}/imports/template', [GuestImportController::class, 'template'])
            ->name('events.imports.template');
        Route::post('/events/{event}/imports/preview', [GuestImportController::class, 'preview'])
            ->middleware('throttle:heavy-actions')
            ->name('events.imports.preview');
        Route::get('/events/{event}/imports/preview/{token}/failed-report', [GuestImportController::class, 'downloadPreviewErrors'])
            ->name('events.imports.preview-failed-report');
        Route::post('/events/{event}/imports/confirm', [GuestImportController::class, 'confirm'])
            ->middleware('throttle:heavy-actions')
            ->name('events.imports.confirm');
        Route::get('/events/{event}/imports/{importBatch}/failed-report', [GuestImportController::class, 'failedReport'])
            ->name('events.imports.failed-report');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
