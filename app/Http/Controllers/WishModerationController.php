<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Wish;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WishModerationController extends Controller
{
    public function index(Request $request, Event $event): View
    {
        Gate::authorize('viewAny', [Wish::class, $event]);

        $filter = $request->string('visibility')->toString();

        $wishes = Wish::query()
            ->where('event_id', $event->id)
            ->with('guest:id,name,is_unregistered')
            ->when($filter === 'visible', fn ($q) => $q->where('is_visible', true))
            ->when($filter === 'hidden', fn ($q) => $q->where('is_visible', false))
            ->orderByDesc('is_pinned')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all' => Wish::query()->where('event_id', $event->id)->count(),
            'visible' => Wish::query()->where('event_id', $event->id)->where('is_visible', true)->count(),
            'hidden' => Wish::query()->where('event_id', $event->id)->where('is_visible', false)->count(),
        ];

        return view('wishes.index', [
            'event' => $event,
            'wishes' => $wishes,
            'filter' => $filter,
            'counts' => $counts,
        ]);
    }

    public function toggleVisibility(Event $event, Wish $wish): RedirectResponse
    {
        Gate::authorize('update', $wish);
        abort_if($wish->event_id !== $event->id, 404);

        $newState = ! $wish->is_visible;
        $wish->update([
            'is_visible' => $newState,
            'is_approved' => $newState,
        ]);

        return back()->with(
            'success',
            $newState ? 'Ucapan ditampilkan pada halaman undangan.' : 'Ucapan disembunyikan dari halaman undangan.'
        );
    }

    public function togglePin(Event $event, Wish $wish): RedirectResponse
    {
        Gate::authorize('update', $wish);
        abort_if($wish->event_id !== $event->id, 404);

        $wish->update(['is_pinned' => ! $wish->is_pinned]);

        return back()->with('success', $wish->is_pinned ? 'Ucapan disematkan di urutan teratas.' : 'Sematkan ucapan dilepas.');
    }

    public function destroy(Event $event, Wish $wish): RedirectResponse
    {
        Gate::authorize('delete', $wish);
        abort_if($wish->event_id !== $event->id, 404);

        $wish->delete();

        return back()->with('success', 'Ucapan berhasil dihapus.');
    }
}
