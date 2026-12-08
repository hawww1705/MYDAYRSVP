<?php

namespace App\Http\Controllers;

use App\Enums\AnimationTemplate;
use App\Enums\InvitationMode;
use App\Enums\PaxRule;
use App\Enums\RsvpStatus;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Organization;
use App\Models\RsvpLog;
use App\Models\Theme;
use App\Models\Wish;
use App\Services\GoogleSheetsSyncService;
use App\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Event::class);

        $search = trim($request->string('search')->toString());

        $events = Event::query()
            ->with(['organization', 'theme'])
            ->withCount([
                'guests',
                'guests as attending_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Attending),
                'guests as pending_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Pending),
                'guests as declined_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Declined),
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('couple_title', 'like', "%{$search}%")
                        ->orWhere('venue', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('event_date')
            ->paginate(10)
            ->withQueryString();

        return view('events.index', [
            'events' => $events,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Event::class);

        $organizations = $request->user()?->isSuperAdmin()
            ? Organization::query()->orderBy('name')->get()
            : collect();

        $organizationId = app(TenantContext::class)->resolveOrganizationId()
            ?? $request->user()?->organization_id;

        $themes = Theme::query()
            ->availableFor($organizationId)
            ->orderBy('name')
            ->get();

        return view('events.create', [
            'organizations' => $organizations,
            'themes' => $themes,
            'paxRules' => PaxRule::cases(),
            'invitationModes' => InvitationMode::cases(),
            'animationTemplates' => AnimationTemplate::cases(),
        ]);
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (($validated['invitation_mode'] ?? InvitationMode::Standard->value) === InvitationMode::Animated->value) {
            $template = AnimationTemplate::tryFrom((string) ($validated['animation_template'] ?? ''))
                ?? AnimationTemplate::VintageGarden;
            $validated['theme_id'] = null;
            $validated['theme_tokens'] = $template->defaultTokens();
        } else {
            $validated['theme_tokens'] = Theme::filterDesignTokens($validated['theme_tokens'] ?? null);
        }

        $validated['animation_settings'] = Event::sanitizeAnimationSettings($validated['animation_settings'] ?? null);

        $event = Event::create($validated);

        return redirect()
            ->route('events.guests.index', $event)
            ->with('success', "Event \"{$event->name}\" berhasil dibuat.");
    }

    public function show(Request $request, Event $event, GoogleSheetsSyncService $sheetsService): JsonResponse|View
    {
        Gate::authorize('view', $event);

        $event->load(['organization', 'theme'])->loadCount(['importBatches', 'media', 'wishes']);

        $dashboardData = $this->buildDashboardPayload($event);

        if ($request->expectsJson()) {
            return response()->json($dashboardData);
        }

        return view('events.show', [
            'event' => $event,
            'stats' => $dashboardData['stats'],
            'pendingGuests' => $dashboardData['pending_guests'],
            'recentWishes' => $dashboardData['recent_wishes'],
            'recentLogs' => $dashboardData['recent_logs'],
            'rsvpStatuses' => RsvpStatus::cases(),
            'reminderTemplate' => $event->reminderTemplate(),
            'serviceAccountEmail' => $sheetsService->getServiceAccountEmail($event->organization),
            'initialDashboardPayload' => $dashboardData,
        ]);
    }

    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        $themes = Theme::query()
            ->availableFor($event->organization_id)
            ->orderBy('name')
            ->get();

        return view('events.edit', [
            'event' => $event,
            'themes' => $themes,
            'paxRules' => PaxRule::cases(),
            'invitationModes' => InvitationMode::cases(),
            'animationTemplates' => AnimationTemplate::cases(),
        ]);
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $validated = $request->validated();
        $mode = $validated['invitation_mode'] ?? $event->invitationModeValue();

        if ($mode === InvitationMode::Animated->value) {
            $template = AnimationTemplate::tryFrom((string) ($validated['animation_template'] ?? $event->animationTemplateValue()))
                ?? AnimationTemplate::VintageGarden;
            $validated['theme_id'] = null;
            $validated['theme_tokens'] = $template->defaultTokens();
        } else {
            $validated['theme_tokens'] = Theme::filterDesignTokens($validated['theme_tokens'] ?? null);
        }

        if (array_key_exists('animation_settings', $validated)) {
            $validated['animation_settings'] = Event::sanitizeAnimationSettings($validated['animation_settings']);
        }

        $event->update($validated);

        return redirect()
            ->route('events.index')
            ->with('success', "Event \"{$event->name}\" berhasil diperbarui.");
    }

    public function updateReminderTemplate(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $validated = $request->validate([
            'reminder_template' => ['required', 'string', 'max:2000'],
        ], [
            'reminder_template.required' => 'Template pesan pengingat wajib diisi.',
        ]);

        $content = is_array($event->content) ? $event->content : [];
        $content['reminder_template'] = trim($validated['reminder_template']);

        $event->update(['content' => $content]);

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Template pesan pengingat WhatsApp berhasil diperbarui.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $eventName = $event->name;
        $event->delete();

        return redirect()
            ->route('events.index')
            ->with('success', "Event \"{$eventName}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDashboardPayload(Event $event): array
    {
        $aggregates = Guest::query()
            ->where('event_id', $event->id)
            ->selectRaw(
                'COUNT(*) as total_guests,
                COALESCE(SUM(CASE WHEN rsvp_status = ? THEN 1 ELSE 0 END), 0) as attending_guests,
                COALESCE(SUM(CASE WHEN rsvp_status = ? THEN 1 ELSE 0 END), 0) as declined_guests,
                COALESCE(SUM(CASE WHEN rsvp_status = ? THEN 1 ELSE 0 END), 0) as pending_guests,
                COALESCE(SUM(CASE WHEN link_sent_at IS NOT NULL OR first_opened_at IS NOT NULL THEN 1 ELSE 0 END), 0) as sent_guests,
                COALESCE(SUM(CASE WHEN first_opened_at IS NOT NULL THEN 1 ELSE 0 END), 0) as opened_guests,
                COALESCE(SUM(pax_allocated), 0) as total_pax_allocated,
                COALESCE(SUM(CASE WHEN rsvp_status = ? THEN COALESCE(pax_confirmed, 0) ELSE 0 END), 0) as total_pax_confirmed',
                [
                    RsvpStatus::Attending->value,
                    RsvpStatus::Declined->value,
                    RsvpStatus::Pending->value,
                    RsvpStatus::Attending->value,
                ]
            )
            ->toBase()
            ->first();

        $totalGuests = (int) ($aggregates->total_guests ?? 0);
        $attendingGuests = (int) ($aggregates->attending_guests ?? 0);
        $declinedGuests = (int) ($aggregates->declined_guests ?? 0);
        $pendingGuests = (int) ($aggregates->pending_guests ?? 0);
        $sentGuests = (int) ($aggregates->sent_guests ?? 0);
        $openedGuests = (int) ($aggregates->opened_guests ?? 0);
        $respondedGuests = $attendingGuests + $declinedGuests;

        $totalPaxAllocated = (int) ($aggregates->total_pax_allocated ?? 0);
        $totalPaxConfirmed = (int) ($aggregates->total_pax_confirmed ?? 0);

        $responsePercentage = $totalGuests > 0 ? round(($respondedGuests / $totalGuests) * 100, 1) : 0.0;
        $attendingPercentage = $totalGuests > 0 ? round(($attendingGuests / $totalGuests) * 100, 1) : 0.0;
        $declinedPercentage = $totalGuests > 0 ? round(($declinedGuests / $totalGuests) * 100, 1) : 0.0;
        $sentPercentage = $totalGuests > 0 ? round(($sentGuests / $totalGuests) * 100, 1) : 0.0;
        $openedPercentage = $totalGuests > 0 ? round(($openedGuests / $totalGuests) * 100, 1) : 0.0;

        $pendingList = Guest::query()
            ->where('event_id', $event->id)
            ->where('rsvp_status', RsvpStatus::Pending)
            ->orderBy('name')
            ->limit(25)
            ->get()
            ->map(function (Guest $guest) use ($event): array {
                $guest->setRelation('event', $event);

                return [
                    'id' => $guest->id,
                    'name' => $guest->name,
                    'phone' => $guest->phone,
                    'category' => $guest->category,
                    'pax_allocated' => $guest->pax_allocated,
                    'link_status_label' => $guest->linkStatusLabel(),
                    'link_status_badge' => $guest->linkStatusBadgeClasses(),
                    'whatsapp_reminder_url' => $guest->whatsappReminderUrl($event),
                    'show_url' => route('events.guests.show', [$event, $guest]),
                ];
            })
            ->values()
            ->all();

        $wishesCount = Wish::query()
            ->where('event_id', $event->id)
            ->count();

        $recentWishes = Wish::query()
            ->where('event_id', $event->id)
            ->with('guest:id,name')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Wish $wish): array => [
                'id' => $wish->id,
                'sender_name' => $wish->sender_name,
                'message' => $wish->message,
                'is_visible' => $wish->is_visible,
                'is_pinned' => $wish->is_pinned,
                'created_at' => $wish->created_at?->translatedFormat('d M Y H:i'),
            ])
            ->values()
            ->all();

        $recentLogs = RsvpLog::query()
            ->where('event_id', $event->id)
            ->with(['guest:id,name', 'user:id,name'])
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (RsvpLog $log): array => [
                'id' => $log->id,
                'guest_name' => $log->guest?->name ?? '-',
                'source_label' => $log->source->label(),
                'actor' => $log->user?->name ?? 'Tamu',
                'from_status_label' => $log->from_rsvp_status?->label(),
                'to_status_label' => $log->to_rsvp_status?->label(),
                'to_pax_confirmed' => $log->to_pax_confirmed,
                'note' => $log->note,
                'created_at' => $log->created_at?->translatedFormat('d M Y H:i'),
            ])
            ->values()
            ->all();

        return [
            'stats' => [
                'total_guests' => $totalGuests,
                'attending_guests' => $attendingGuests,
                'declined_guests' => $declinedGuests,
                'pending_guests' => $pendingGuests,
                'sent_guests' => $sentGuests,
                'opened_guests' => $openedGuests,
                'responded_guests' => $respondedGuests,
                'total_pax_allocated' => $totalPaxAllocated,
                'total_pax_confirmed' => $totalPaxConfirmed,
                'response_percentage' => $responsePercentage,
                'attending_percentage' => $attendingPercentage,
                'declined_percentage' => $declinedPercentage,
                'sent_percentage' => $sentPercentage,
                'opened_percentage' => $openedPercentage,
                'wishes_count' => $wishesCount,
            ],
            'pending_guests' => $pendingList,
            'recent_wishes' => $recentWishes,
            'recent_logs' => $recentLogs,
            'refreshed_at' => now()->format('H:i:s'),
        ];
    }
}
