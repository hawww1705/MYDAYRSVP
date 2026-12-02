<?php

namespace App\Http\Controllers;

use App\Enums\MediaCollection;
use App\Enums\PaxRule;
use App\Enums\RsvpLogSource;
use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Media;
use App\Models\Theme;
use App\Models\Wish;
use App\Services\RsvpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicInvitationController extends Controller
{
    public const INVALID_CODE_MAX_ATTEMPTS = 10;

    public const GLOBAL_INVALID_CODE_MAX_ATTEMPTS = 25;

    public function show(Request $request, string $slug): View
    {
        $isAdminPreview = $request->boolean('preview');
        $accessCode = strtoupper(trim($request->string('code')->toString()));

        $event = $this->resolvePublicEvent($slug, $accessCode, $isAdminPreview);

        if ($isAdminPreview) {
            abort_unless($request->user()?->can('view', $event) ?? false, 404);
        }

        $guest = null;
        $invalidCode = false;

        if ($accessCode !== '') {
            $invalidCodeKey = 'public-invalid-code:'.$slug.':'.$request->ip();
            $globalInvalidKey = 'public-invalid-code-ip:'.$request->ip();

            if (
                ! $isAdminPreview
                && (
                    RateLimiter::tooManyAttempts($invalidCodeKey, self::INVALID_CODE_MAX_ATTEMPTS)
                    || RateLimiter::tooManyAttempts($globalInvalidKey, self::GLOBAL_INVALID_CODE_MAX_ATTEMPTS)
                )
            ) {
                abort(429, 'Terlalu banyak percobaan kode undangan yang salah. Silakan coba lagi nanti.');
            }

            $guest = Guest::withoutGlobalScopes()
                ->where('event_id', $event->id)
                ->where('access_code', $accessCode)
                ->first();

            if ($guest !== null && ! $isAdminPreview) {
                $now = now();
                Guest::withoutGlobalScopes()
                    ->whereKey($guest->id)
                    ->update([
                        'first_opened_at' => DB::raw('COALESCE(first_opened_at, NOW())'),
                        'opened_at' => DB::raw('COALESCE(opened_at, NOW())'),
                        'last_opened_at' => $now,
                        'open_count' => DB::raw('open_count + 1'),
                        'updated_at' => $now,
                    ]);
                $guest->refresh();
            } elseif ($guest === null) {
                $invalidCode = true;
                if (! $isAdminPreview) {
                    RateLimiter::hit($invalidCodeKey, 60);
                    RateLimiter::hit($globalInvalidKey, 60);
                }
            }
        }

        $mediaAll = Media::withoutGlobalScopes()
            ->where('event_id', $event->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $mediaGrouped = [
            'cover' => $mediaAll->firstWhere('collection', MediaCollection::Cover),
            'groom' => $mediaAll->firstWhere('collection', MediaCollection::Groom),
            'bride' => $mediaAll->firstWhere('collection', MediaCollection::Bride),
            'qris' => $mediaAll->firstWhere('collection', MediaCollection::Qris),
            'gallery' => $mediaAll->where('collection', MediaCollection::Gallery)->values(),
            'backgrounds' => $mediaAll->where('collection', MediaCollection::Background)->keyBy('section_key'),
            'music' => $mediaAll->where('collection', MediaCollection::Music)->values(),
        ];

        $wishes = Wish::withoutGlobalScopes()
            ->where('event_id', $event->id)
            ->where('is_visible', true)
            ->orderByDesc('is_pinned')
            ->latest('id')
            ->paginate(4, ['*'], 'wish_page')
            ->withQueryString();

        $tokens = $this->sanitizeCssTokens($event->resolvedThemeTokens());
        $googleFontsUrl = $this->buildGoogleFontsUrl($tokens);
        $content = $event->resolvedContent();
        $sections = collect($event->resolvedSections())->where('enabled', true)->values()->all();

        $canRsvp = $guest !== null || $event->allow_rsvp_without_code;
        $deadlinePassed = $event->isRsvpDeadlinePassed();
        $maxPax = $event->pax_rule === PaxRule::MaxAllocation
            ? ($guest !== null ? max(1, (int) $guest->pax_allocated) : 2)
            : RsvpService::WEB_UNLIMITED_MAX_PAX;

        return view('invitations.show', [
            'event' => $event,
            'guest' => $guest,
            'invalidCode' => $invalidCode,
            'canRsvp' => $canRsvp,
            'deadlinePassed' => $deadlinePassed,
            'maxPax' => $maxPax,
            'submissionToken' => (string) Str::uuid(),
            'tokens' => $tokens,
            'googleFontsUrl' => $googleFontsUrl,
            'content' => $content,
            'sections' => $sections,
            'mediaGrouped' => $mediaGrouped,
            'wishes' => $wishes,
            'isAdminPreview' => $isAdminPreview,
        ]);
    }

    public function submitRsvp(Request $request, string $slug, RsvpService $rsvpService): JsonResponse|RedirectResponse
    {
        $accessCode = strtoupper(trim($request->string('access_code')->toString()));
        $event = $this->resolvePublicEvent($slug, $accessCode, false);

        // Honeypot anti-bot: jika kolom jebakan diisi, abaikan tanpa menyimpan apa pun
        if (filled($request->input('website'))) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Terima kasih atas respons Anda.']);
            }

            return redirect($event->publicUrl().'#section-rsvp')
                ->with('rsvp_success', 'Terima kasih atas respons Anda.');
        }

        if ($event->isRsvpDeadlinePassed()) {
            $msg = 'Batas waktu konfirmasi RSVP untuk acara ini telah berakhir.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'errors' => ['rsvp_status' => [$msg]]], 422);
            }

            return back()->withErrors(['rsvp_status' => $msg])->withInput();
        }

        $submissionToken = trim($request->string('submission_token')->toString());

        if ($submissionToken !== '' && ! Cache::add("rsvp_submit:{$event->id}:{$submissionToken}", true, now()->addMinutes(5))) {
            $redirectUrl = $event->publicUrl($accessCode !== '' ? $accessCode : null).'#section-rsvp';
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Konfirmasi Anda sudah kami terima.']);
            }

            return redirect($redirectUrl)->with('rsvp_success', 'Konfirmasi Anda sudah kami terima.');
        }

        $lockKey = "public-rsvp-lock:{$event->id}:".($accessCode !== '' ? $accessCode : $request->ip());

        return Cache::lock($lockKey, 10)->block(5, function () use ($request, $slug, $event, $accessCode, $rsvpService) {
            $guest = null;
            if ($accessCode !== '') {
                $invalidCodeKey = 'public-invalid-code:'.$slug.':'.$request->ip();
                $globalInvalidKey = 'public-invalid-code-ip:'.$request->ip();

                if (
                    RateLimiter::tooManyAttempts($invalidCodeKey, self::INVALID_CODE_MAX_ATTEMPTS)
                    || RateLimiter::tooManyAttempts($globalInvalidKey, self::GLOBAL_INVALID_CODE_MAX_ATTEMPTS)
                ) {
                    abort(429, 'Terlalu banyak percobaan kode undangan yang salah.');
                }

                $guest = Guest::withoutGlobalScopes()
                    ->where('event_id', $event->id)
                    ->where('access_code', $accessCode)
                    ->first();

                if ($guest === null) {
                    RateLimiter::hit($invalidCodeKey, 60);
                    RateLimiter::hit($globalInvalidKey, 60);
                    $msg = 'Kode undangan tidak valid.';
                    if ($request->expectsJson()) {
                        return response()->json(['message' => $msg, 'errors' => ['access_code' => [$msg]]], 422);
                    }

                    return back()->withErrors(['access_code' => $msg])->withInput();
                }
            } elseif (! $event->allow_rsvp_without_code) {
                abort(403, 'Konfirmasi RSVP hanya dibuka melalui link undangan pribadi.');
            }

            $maxPax = $event->pax_rule === PaxRule::MaxAllocation
                ? ($guest !== null ? max(1, (int) $guest->pax_allocated) : 2)
                : RsvpService::WEB_UNLIMITED_MAX_PAX;

            $isAttending = $request->input('rsvp_status') === RsvpStatus::Attending->value;

            $rules = [
                'rsvp_status' => ['required', Rule::in([RsvpStatus::Attending->value, RsvpStatus::Declined->value])],
                'pax_confirmed' => $isAttending
                    ? ['required', 'integer', 'min:1', "max:{$maxPax}"]
                    : ['nullable', 'integer', 'min:0', 'max:50'],
                'wish_message' => ['nullable', 'string', 'max:500'],
            ];

            if ($guest === null) {
                $rules['guest_name'] = ['required', 'string', 'min:2', 'max:120'];
            }

            $validated = $request->validate($rules, [
                'guest_name.required' => 'Nama Anda wajib diisi.',
                'rsvp_status.required' => 'Pilih konfirmasi kehadiran Anda.',
                'rsvp_status.in' => 'Pilihan kehadiran tidak valid.',
                'pax_confirmed.required' => 'Jumlah tamu hadir wajib dipilih.',
                'pax_confirmed.min' => 'Jumlah tamu hadir minimal 1 orang.',
                'pax_confirmed.max' => "Jumlah tamu hadir maksimal {$maxPax} orang.",
                'wish_message.max' => 'Ucapan maksimal 500 karakter.',
            ]);

            if ($guest === null) {
                $guestName = trim((string) $validated['guest_name']);

                $recentSame = Guest::withoutGlobalScopes()
                    ->where('event_id', $event->id)
                    ->where('is_unregistered', true)
                    ->where('name', $guestName)
                    ->where('created_at', '>=', now()->subSeconds(60))
                    ->first();

                $guest = $recentSame ?? Guest::withoutGlobalScopes()->create([
                    'organization_id' => $event->organization_id,
                    'event_id' => $event->id,
                    'name' => $guestName,
                    'phone' => null,
                    'pax_allocated' => $event->pax_rule === PaxRule::Unlimited ? RsvpService::WEB_UNLIMITED_MAX_PAX : 2,
                    'category' => 'Tidak Terdaftar',
                    'is_unregistered' => true,
                    'rsvp_status' => RsvpStatus::Pending,
                    'first_opened_at' => now(),
                    'opened_at' => now(),
                    'last_opened_at' => now(),
                    'open_count' => 1,
                ]);
            }

            $pax = $isAttending ? (int) $validated['pax_confirmed'] : null;

            $recordedGuest = $rsvpService->record(
                guest: $guest,
                status: $validated['rsvp_status'],
                pax: $pax,
                source: RsvpLogSource::Web->value,
                note: 'Konfirmasi melalui halaman undangan publik.',
                userId: null,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
            );

            $wishMessage = trim((string) ($validated['wish_message'] ?? ''));
            $wishPendingApproval = false;

            if ($wishMessage !== '') {
                $duplicateWish = Wish::withoutGlobalScopes()
                    ->where('event_id', $event->id)
                    ->where('guest_id', $recordedGuest->id)
                    ->where('message', $wishMessage)
                    ->where('created_at', '>=', now()->subSeconds(60))
                    ->exists();

                if (! $duplicateWish) {
                    $isVisible = ! $event->wish_moderation;
                    $wishPendingApproval = ! $isVisible;

                    Wish::withoutGlobalScopes()->create([
                        'organization_id' => $event->organization_id,
                        'event_id' => $event->id,
                        'guest_id' => $recordedGuest->id,
                        'sender_name' => $recordedGuest->name,
                        'message' => $wishMessage,
                        'is_approved' => $isVisible,
                        'is_visible' => $isVisible,
                        'is_pinned' => false,
                    ]);
                }
            }

            $successText = $recordedGuest->rsvp_status === RsvpStatus::Attending
                ? "Terima kasih {$recordedGuest->name}, konfirmasi Hadir ({$recordedGuest->pax_confirmed} orang) telah tersimpan."
                : "Terima kasih {$recordedGuest->name}, konfirmasi Tidak Hadir telah tersimpan.";

            if ($wishPendingApproval) {
                $successText .= ' Ucapan Anda sedang menunggu persetujuan panitia.';
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $successText,
                    'rsvp_status' => $recordedGuest->rsvp_status->value,
                    'pax_confirmed' => $recordedGuest->pax_confirmed,
                    'wish_pending_approval' => $wishPendingApproval,
                ]);
            }

            $redirectUrl = $event->publicUrl($accessCode !== '' ? $recordedGuest->access_code : null).'#section-rsvp';

            return redirect($redirectUrl)->with('rsvp_success', $successText);
        });
    }

    public function calendar(string $slug): Response
    {
        $event = Event::withoutGlobalScopes()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $content = $event->resolvedContent();
        $start = ($event->ceremony_date ?? $event->event_date ?? now())->copy()->timezone('Asia/Jakarta');
        $end = $start->copy()->addHours(3);

        $title = $this->escapeIcsText($content['couple_title'].' - '.$event->name);
        $location = $this->escapeIcsText(trim(($event->venue ?? '').' '.($event->venue_address ?? '')));
        $description = $this->escapeIcsText('Undangan Digital: '.$event->publicUrl());
        $uid = $event->slug.'-'.$event->id.'@undangan.local';

        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//EO Undangan Digital//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$uid,
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start->copy()->utc()->format('Ymd\THis\Z'),
            'DTEND:'.$end->copy()->utc()->format('Ymd\THis\Z'),
            'SUMMARY:'.$title,
            'LOCATION:'.$location,
            'DESCRIPTION:'.$description,
            'END:VEVENT',
            'END:VCALENDAR',
        ]);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="save-the-date-'.$event->slug.'.ics"',
        ]);
    }

    /**
     * Resolusi event publik berdasarkan slug dan prioritaskan event yang memiliki access_code terkait bila ada.
     */
    private function resolvePublicEvent(string $slug, string $accessCode, bool $isAdminPreview): Event
    {
        $baseQuery = Event::withoutGlobalScopes()
            ->with(['theme', 'organization'])
            ->where('slug', $slug);

        if (! $isAdminPreview) {
            $baseQuery->where('is_published', true);
        }

        if ($accessCode !== '') {
            $matchedByCode = (clone $baseQuery)
                ->whereExists(function ($q) use ($accessCode): void {
                    $q->select(DB::raw(1))
                        ->from('guests')
                        ->whereColumn('guests.event_id', 'events.id')
                        ->where('guests.access_code', $accessCode);
                })
                ->first();

            if ($matchedByCode !== null) {
                return $matchedByCode;
            }
        }

        return $baseQuery->firstOrFail();
    }

    /**
     * Pastikan nilai CSS variable aman dari injeksi tag/karakter berbahaya atau url()/expression().
     *
     * @param  array<string, string>  $tokens
     * @return array<string, string>
     */
    private function sanitizeCssTokens(array $tokens): array
    {
        $defaults = Theme::baseDesignTokens();
        $clean = [];

        foreach ($tokens as $key => $value) {
            $k = (string) $key;
            if (! array_key_exists($k, $defaults)) {
                continue;
            }

            $val = trim((string) $value);
            $lower = strtolower($val);

            if (
                $val === ''
                || str_contains($lower, 'url(')
                || str_contains($lower, 'expression(')
                || str_contains($lower, 'javascript:')
                || str_contains($lower, '@import')
                || preg_match('/[<>\{\};\\\\]/', $val)
            ) {
                $clean[$k] = $defaults[$k];

                continue;
            }

            $clean[$k] = $val;
        }

        return array_merge($defaults, $clean);
    }

    private function buildGoogleFontsUrl(array $tokens): string
    {
        $fonts = Theme::availableFonts();
        $headingVal = (string) ($tokens['--font-heading'] ?? '');
        $bodyVal = (string) ($tokens['--font-body'] ?? '');

        $families = [];
        foreach ($fonts as $fontName => $meta) {
            if (str_contains($headingVal, $fontName) || str_contains($bodyVal, $fontName)) {
                $families[] = 'family='.$meta['google'];
            }
        }

        if (count($families) === 0) {
            $families[] = 'family='.$fonts['Playfair Display']['google'];
            $families[] = 'family='.$fonts['Plus Jakarta Sans']['google'];
        }

        return 'https://fonts.googleapis.com/css2?'.implode('&', array_unique($families)).'&display=swap';
    }

    private function escapeIcsText(string $text): string
    {
        $text = str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $text);

        return trim($text);
    }
}
