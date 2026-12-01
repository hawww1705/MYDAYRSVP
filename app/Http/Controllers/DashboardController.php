<?php

namespace App\Http\Controllers;

use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $guestAggregates = Guest::query()
            ->selectRaw(
                'COUNT(*) as total_guests,
                COALESCE(SUM(CASE WHEN rsvp_status = ? THEN 1 ELSE 0 END), 0) as attending_guests,
                COALESCE(SUM(CASE WHEN rsvp_status = ? THEN 1 ELSE 0 END), 0) as pending_guests,
                COALESCE(SUM(CASE WHEN rsvp_status = ? THEN 1 ELSE 0 END), 0) as declined_guests,
                COALESCE(SUM(CASE WHEN rsvp_status = ? THEN COALESCE(pax_confirmed, 0) ELSE 0 END), 0) as total_pax_confirmed',
                [
                    RsvpStatus::Attending->value,
                    RsvpStatus::Pending->value,
                    RsvpStatus::Declined->value,
                    RsvpStatus::Attending->value,
                ]
            )
            ->toBase()
            ->first();

        $stats = [
            'total_events' => Event::count(),
            'total_guests' => (int) ($guestAggregates->total_guests ?? 0),
            'attending_guests' => (int) ($guestAggregates->attending_guests ?? 0),
            'pending_guests' => (int) ($guestAggregates->pending_guests ?? 0),
            'declined_guests' => (int) ($guestAggregates->declined_guests ?? 0),
            'total_pax_confirmed' => (int) ($guestAggregates->total_pax_confirmed ?? 0),
        ];

        $recentEvents = Event::query()
            ->with('organization')
            ->withCount([
                'guests',
                'guests as attending_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Attending),
                'guests as pending_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Pending),
            ])
            ->orderBy('event_date')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'stats' => $stats,
            'recentEvents' => $recentEvents,
        ]);
    }
}
