@props(['event', 'activeTab' => 'overview'])

<div class="mb-6 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <a href="{{ route('events.index') }}" class="font-medium text-indigo-600 hover:text-indigo-700">&larr; Semua Event</a>
                <span>/</span>
                <span class="font-mono text-slate-400">{{ $event->slug }}</span>
                @if ($event->is_published)
                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 ring-1 ring-emerald-600/20">Publik</span>
                @else
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 ring-1 ring-slate-300/60">Draf</span>
                @endif
            </div>
            <h2 class="mt-1.5 truncate text-xl font-bold text-slate-900">{{ $event->name }}</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $event->event_date?->translatedFormat('l, d M Y · H:i') }}
                @if ($event->venue)
                    <span class="mx-1.5">&middot;</span>{{ $event->venue }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('invitations.show', ['slug' => $event->slug, 'preview' => $event->is_published ? null : 1]) }}"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
            >
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                </svg>
                <span>Lihat Undangan</span>
            </a>
            <a
                href="{{ route('events.exports.rsvp', $event) }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
            >
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                <span>Export RSVP (.xlsx)</span>
            </a>
            <a
                href="{{ route('events.edit', $event) }}"
                class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
            >
                Pengaturan Event
            </a>
        </div>
    </div>

    <div class="mt-5 flex gap-2 overflow-x-auto border-t border-slate-100 pt-4">
        <a
            href="{{ route('events.show', $event) }}"
            class="shrink-0 rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'overview' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}"
        >
            Dashboard Event
        </a>
        <a
            href="{{ route('events.guests.index', $event) }}"
            class="shrink-0 rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'guests' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}"
        >
            Daftar Tamu &amp; Link
        </a>
        <a
            href="{{ route('events.imports.index', $event) }}"
            class="shrink-0 rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'imports' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}"
        >
            Import Excel
        </a>
        <a
            href="{{ route('events.editor.show', $event) }}"
            class="shrink-0 rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'editor' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}"
        >
            Editor Konten &amp; Tema
        </a>
        <a
            href="{{ route('events.wishes.index', $event) }}"
            class="shrink-0 rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'wishes' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}"
        >
            Moderasi Ucapan
        </a>
    </div>
</div>
