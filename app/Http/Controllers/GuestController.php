<?php

namespace App\Http\Controllers;

use App\Enums\RsvpLogSource;
use App\Enums\RsvpStatus;
use App\Http\Requests\OverrideGuestStatusRequest;
use App\Http\Requests\StoreGuestRequest;
use App\Http\Requests\UpdateGuestRequest;
use App\Models\Event;
use App\Models\Guest;
use App\Models\RsvpLog;
use App\Models\Wish;
use App\Services\PhoneNumberNormalizer;
use App\Services\RsvpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class GuestController extends Controller
{
    public function index(Request $request, Event $event): View
    {
        Gate::authorize('viewAny', [Guest::class, $event]);

        $search = trim($request->string('search')->toString());
        $rsvpStatus = $request->string('rsvp_status')->toString();
        $linkStatus = $request->string('link_status')->toString();

        $guests = Guest::query()
            ->where('event_id', $event->id)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('access_code', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->when(
                $rsvpStatus !== '' && RsvpStatus::tryFrom($rsvpStatus) !== null,
                fn ($query) => $query->where('rsvp_status', $rsvpStatus)
            )
            ->when($linkStatus === 'unsent', fn ($query) => $query->whereNull('link_sent_at')->whereNull('first_opened_at'))
            ->when($linkStatus === 'sent', fn ($query) => $query->whereNotNull('link_sent_at')->whereNull('first_opened_at'))
            ->when($linkStatus === 'opened', fn ($query) => $query->whereNotNull('first_opened_at'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $guests->getCollection()->each(fn (Guest $guest) => $guest->setRelation('event', $event));

        $event->loadMissing('organization');

        $aggregates = Guest::query()
            ->where('event_id', $event->id)
            ->selectRaw(
                'COUNT(*) as total,
                COALESCE(SUM(CASE WHEN rsvp_status = ? THEN 1 ELSE 0 END), 0) as attending,
                COALESCE(SUM(CASE WHEN rsvp_status = ? THEN 1 ELSE 0 END), 0) as pending,
                COALESCE(SUM(CASE WHEN rsvp_status = ? THEN 1 ELSE 0 END), 0) as declined,
                COALESCE(SUM(CASE WHEN first_opened_at IS NOT NULL THEN 1 ELSE 0 END), 0) as opened,
                COALESCE(SUM(CASE WHEN link_sent_at IS NOT NULL THEN 1 ELSE 0 END), 0) as sent,
                COALESCE(SUM(CASE WHEN is_unregistered = 1 THEN 1 ELSE 0 END), 0) as unregistered,
                COALESCE(SUM(pax_allocated), 0) as pax_allocated,
                COALESCE(SUM(CASE WHEN rsvp_status = ? THEN COALESCE(pax_confirmed, 0) ELSE 0 END), 0) as pax_confirmed',
                [
                    RsvpStatus::Attending->value,
                    RsvpStatus::Pending->value,
                    RsvpStatus::Declined->value,
                    RsvpStatus::Attending->value,
                ]
            )
            ->toBase()
            ->first();

        $summary = [
            'total' => (int) ($aggregates->total ?? 0),
            'attending' => (int) ($aggregates->attending ?? 0),
            'pending' => (int) ($aggregates->pending ?? 0),
            'declined' => (int) ($aggregates->declined ?? 0),
            'opened' => (int) ($aggregates->opened ?? 0),
            'sent' => (int) ($aggregates->sent ?? 0),
            'unregistered' => (int) ($aggregates->unregistered ?? 0),
            'pax_allocated' => (int) ($aggregates->pax_allocated ?? 0),
            'pax_confirmed' => (int) ($aggregates->pax_confirmed ?? 0),
        ];

        return view('guests.index', [
            'event' => $event,
            'guests' => $guests,
            'summary' => $summary,
            'search' => $search,
            'rsvpStatus' => $rsvpStatus,
            'linkStatus' => $linkStatus,
            'rsvpStatuses' => RsvpStatus::cases(),
            'whatsappTemplate' => $event->whatsappTemplate(),
        ]);
    }

    public function bulkMessages(Event $event): JsonResponse
    {
        Gate::authorize('viewAny', [Guest::class, $event]);

        $messages = Guest::query()
            ->where('event_id', $event->id)
            ->select(['id', 'event_id', 'name', 'phone', 'access_code'])
            ->orderBy('name')
            ->get()
            ->map(function (Guest $guest) use ($event): string {
                $guest->setRelation('event', $event);

                return $guest->buildWhatsappMessage($event);
            })
            ->implode("\n\n---\n\n");

        return response()->json([
            'text' => $messages,
        ]);
    }

    public function store(StoreGuestRequest $request, Event $event): RedirectResponse
    {
        $guest = Guest::create([
            ...$request->validated(),
            'organization_id' => $event->organization_id,
            'event_id' => $event->id,
            'rsvp_status' => RsvpStatus::Pending,
        ]);

        return redirect()
            ->route('events.guests.index', $event)
            ->with('success', "Tamu \"{$guest->name}\" berhasil ditambahkan (kode: {$guest->access_code}).");
    }

    public function show(Request $request, Event $event, Guest $guest): JsonResponse|View
    {
        Gate::authorize('view', $guest);

        $guest->setRelation('event', $event);
        $guest->load(['importBatch', 'wishes', 'rsvpLogs.user']);

        if ($request->expectsJson()) {
            return response()->json($this->serializeGuestDetail($event, $guest));
        }

        return view('guests.show', [
            'event' => $event,
            'guest' => $guest,
            'rsvpStatuses' => RsvpStatus::cases(),
        ]);
    }

    public function update(UpdateGuestRequest $request, Event $event, Guest $guest): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $original = $guest->only(['name', 'phone', 'pax_allocated', 'category', 'guest_note']);

        DB::transaction(function () use ($guest, $validated, $original, $request): void {
            $guest->update($validated);

            $changedFields = [];
            $maskedChangesForLog = [];
            foreach ($validated as $key => $value) {
                if (($original[$key] ?? null) != $value) {
                    $changedFields[] = "{$key}: ".($original[$key] ?? '-').' -> '.($value ?? '-');
                    if ($key === 'phone') {
                        $maskedChangesForLog[] = 'phone: '.PhoneNumberNormalizer::mask((string) ($original[$key] ?? '')).' -> '.PhoneNumberNormalizer::mask((string) $value);
                    } else {
                        $maskedChangesForLog[] = "{$key}: ".($original[$key] ?? '-').' -> '.($value ?? '-');
                    }
                }
            }

            if (count($changedFields) > 0) {
                RsvpLog::create([
                    'organization_id' => $guest->organization_id,
                    'event_id' => $guest->event_id,
                    'guest_id' => $guest->id,
                    'user_id' => $request->user()?->id,
                    'source' => RsvpLogSource::Manual,
                    'from_rsvp_status' => $guest->rsvp_status,
                    'to_rsvp_status' => $guest->rsvp_status,
                    'from_pax_confirmed' => $guest->pax_confirmed,
                    'to_pax_confirmed' => $guest->pax_confirmed,
                    'note' => 'Edit manual: '.implode('; ', $changedFields),
                ]);

                Log::info('Data tamu diperbarui secara manual', [
                    'organization_id' => $guest->organization_id,
                    'event_id' => $guest->event_id,
                    'guest_id' => $guest->id,
                    'user_id' => $request->user()?->id,
                    'changes' => $maskedChangesForLog,
                ]);
            }
        });

        $guest->refresh()->load(['importBatch', 'wishes', 'rsvpLogs.user']);
        $guest->setRelation('event', $event);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data tamu berhasil diperbarui.',
                ...$this->serializeGuestDetail($event, $guest),
            ]);
        }

        return back()->with('success', "Data tamu \"{$guest->name}\" berhasil diperbarui.");
    }

    public function overrideStatus(
        OverrideGuestStatusRequest $request,
        Event $event,
        Guest $guest,
        RsvpService $rsvpService,
    ): JsonResponse|RedirectResponse {
        $validated = $request->validated();

        $fromStatus = $guest->rsvp_status;
        $fromPax = $guest->pax_confirmed;
        $toStatus = RsvpStatus::from($validated['rsvp_status']);
        $pax = $toStatus === RsvpStatus::Attending ? (int) $validated['pax_confirmed'] : null;
        $note = trim((string) ($validated['note'] ?? ''));

        $updatedGuest = $rsvpService->record(
            guest: $guest,
            status: $toStatus->value,
            pax: $pax,
            source: RsvpLogSource::Manual->value,
            note: $note !== '' ? $note : 'Override status RSVP oleh admin.',
            userId: $request->user()?->id,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        Log::info('RSVP status tamu di-override secara manual', [
            'organization_id' => $updatedGuest->organization_id,
            'event_id' => $event->id,
            'guest_id' => $updatedGuest->id,
            'user_id' => $request->user()?->id,
            'from_rsvp_status' => $fromStatus->value,
            'to_rsvp_status' => $updatedGuest->rsvp_status->value,
            'from_pax_confirmed' => $fromPax,
            'to_pax_confirmed' => $updatedGuest->pax_confirmed,
            'note' => PhoneNumberNormalizer::maskPhonesInText($note),
        ]);

        $updatedGuest->refresh()->load(['importBatch', 'wishes', 'rsvpLogs.user']);
        $updatedGuest->setRelation('event', $event);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Status RSVP tamu berhasil di-override.',
                ...$this->serializeGuestDetail($event, $updatedGuest),
            ]);
        }

        return back()->with('success', "Status RSVP \"{$updatedGuest->name}\" berhasil diubah ke {$toStatus->label()}.");
    }

    public function regenerateCode(Request $request, Event $event, Guest $guest): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $guest);

        $newCode = Guest::generateUniqueAccessCode($event->id);
        $guest->update(['access_code' => $newCode]);

        $guest->refresh()->load(['importBatch', 'wishes', 'rsvpLogs.user']);
        $guest->setRelation('event', $event);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Kode akses baru untuk \"{$guest->name}\" berhasil dibuat: {$newCode}.",
                ...$this->serializeGuestDetail($event, $guest),
            ]);
        }

        return back()->with('success', "Kode akses \"{$guest->name}\" berhasil diperbarui menjadi {$newCode}.");
    }

    public function markSent(Request $request, Event $event, Guest $guest): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $guest);

        $guest->update([
            'link_sent_at' => now(),
        ]);

        $guest->refresh()->load(['importBatch', 'wishes', 'rsvpLogs.user']);
        $guest->setRelation('event', $event);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Undangan untuk \"{$guest->name}\" ditandai sudah dikirim.",
                ...$this->serializeGuestDetail($event, $guest),
            ]);
        }

        return back()->with('success', "Undangan untuk \"{$guest->name}\" ditandai sudah dikirim.");
    }

    public function updateWhatsappTemplate(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $validated = $request->validate([
            'whatsapp_template' => ['required', 'string', 'max:2000'],
        ], [
            'whatsapp_template.required' => 'Template pesan WhatsApp wajib diisi.',
        ]);

        $content = is_array($event->content) ? $event->content : [];
        $content['whatsapp_template'] = trim($validated['whatsapp_template']);

        $event->update(['content' => $content]);

        return back()->with('success', 'Template pesan WhatsApp berhasil diperbarui.');
    }

    public function destroy(Event $event, Guest $guest): RedirectResponse
    {
        Gate::authorize('delete', $guest);

        $name = $guest->name;
        $guest->delete();

        return redirect()
            ->route('events.guests.index', $event)
            ->with('success', "Tamu \"{$name}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeGuestDetail(Event $event, Guest $guest): array
    {
        return [
            'event' => [
                'id' => $event->id,
                'name' => $event->name,
                'pax_rule' => $event->pax_rule->value,
                'pax_rule_label' => $event->pax_rule->label(),
            ],
            'guest' => [
                'id' => $guest->id,
                'name' => $guest->name,
                'phone' => $guest->phone,
                'access_code' => $guest->access_code,
                'invitation_url' => $guest->invitationUrl(),
                'whatsapp_url' => $guest->whatsappShareUrl($event),
                'whatsapp_message' => $guest->buildWhatsappMessage($event),
                'category' => $guest->category,
                'is_unregistered' => $guest->is_unregistered,
                'guest_note' => $guest->guest_note,
                'pax_allocated' => $guest->pax_allocated,
                'pax_confirmed' => $guest->pax_confirmed,
                'rsvp_status' => $guest->rsvp_status->value,
                'rsvp_status_label' => $guest->rsvp_status->label(),
                'rsvp_status_badge' => $guest->rsvp_status->badgeClasses(),
                'link_status_key' => $guest->linkStatusKey(),
                'link_status_label' => $guest->linkStatusLabel(),
                'link_status_badge' => $guest->linkStatusBadgeClasses(),
                'link_sent_at' => $guest->link_sent_at?->translatedFormat('d M Y H:i'),
                'first_opened_at' => ($guest->first_opened_at ?? $guest->opened_at)?->translatedFormat('d M Y H:i'),
                'last_opened_at' => ($guest->last_opened_at ?? $guest->opened_at)?->translatedFormat('d M Y H:i'),
                'open_count' => $guest->open_count,
                'responded_at' => $guest->responded_at?->translatedFormat('d M Y H:i'),
                'import_batch_file' => $guest->importBatch?->file_name,
                'update_url' => route('events.guests.update', [$event, $guest]),
                'override_url' => route('events.guests.override-status', [$event, $guest]),
                'regenerate_url' => route('events.guests.regenerate-code', [$event, $guest]),
                'mark_sent_url' => route('events.guests.mark-sent', [$event, $guest]),
                'delete_url' => route('events.guests.destroy', [$event, $guest]),
                'show_url' => route('events.guests.show', [$event, $guest]),
            ],
            'wishes' => $guest->wishes->map(fn (Wish $wish): array => [
                'id' => $wish->id,
                'sender_name' => $wish->sender_name,
                'message' => $wish->message,
                'is_visible' => $wish->is_visible,
                'is_approved' => $wish->is_approved,
                'is_pinned' => $wish->is_pinned,
                'created_at' => $wish->created_at?->translatedFormat('d M Y H:i'),
            ])->values()->all(),
            'logs' => $guest->rsvpLogs->map(fn (RsvpLog $log): array => [
                'id' => $log->id,
                'source' => $log->source->value,
                'source_label' => $log->source->label(),
                'user_name' => $log->user?->name ?? 'Tamu',
                'from_status_label' => $log->from_rsvp_status?->label(),
                'to_status_label' => $log->to_rsvp_status?->label(),
                'from_pax_confirmed' => $log->from_pax_confirmed,
                'to_pax_confirmed' => $log->to_pax_confirmed,
                'note' => $log->note,
                'created_at' => $log->created_at?->translatedFormat('d M Y H:i'),
            ])->values()->all(),
        ];
    }
}
