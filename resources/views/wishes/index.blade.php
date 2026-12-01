<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-slate-900">Moderasi Ucapan Tamu</h1>
    </x-slot>

    @include('events.partials.header-tabs', ['event' => $event, 'activeTab' => 'wishes'])

    <div class="space-y-6">
        <!-- Status Moderasi & Filter Bar -->
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-bold text-slate-900">
                    Mode Moderasi Ucapan:
                    @if ($event->wish_moderation)
                        <span class="ml-1 inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Aktif (Menunggu Persetujuan)</span>
                    @else
                        <span class="ml-1 inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Otomatis Tampil</span>
                    @endif
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    Hanya ucapan berstatus <strong>Tampil</strong> yang terlihat di halaman undangan publik.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                <a
                    href="{{ route('events.wishes.index', $event) }}"
                    class="rounded-xl px-3 py-1.5 {{ $filter === '' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                >
                    Semua ({{ $counts['all'] }})
                </a>
                <a
                    href="{{ route('events.wishes.index', ['event' => $event, 'visibility' => 'visible']) }}"
                    class="rounded-xl px-3 py-1.5 {{ $filter === 'visible' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}"
                >
                    Tampil ({{ $counts['visible'] }})
                </a>
                <a
                    href="{{ route('events.wishes.index', ['event' => $event, 'visibility' => 'hidden']) }}"
                    class="rounded-xl px-3 py-1.5 {{ $filter === 'hidden' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-800 hover:bg-amber-100' }}"
                >
                    Menunggu / Disembunyikan ({{ $counts['hidden'] }})
                </a>
            </div>
        </div>

        <!-- Daftar Ucapan -->
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
            @if ($wishes->isEmpty())
                <div class="px-6 py-14 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada ucapan pada filter ini.</p>
                    <p class="mt-1 text-xs text-slate-400">Ucapan dan doa yang dikirim tamu melalui halaman undangan akan muncul di sini.</p>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($wishes as $wish)
                        <div class="flex flex-col gap-4 px-6 py-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-slate-900">{{ $wish->sender_name }}</span>
                                    @if ($wish->is_visible)
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 ring-1 ring-emerald-600/20">Tampil</span>
                                    @else
                                        <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 ring-1 ring-amber-600/20">Disembunyikan / Menunggu</span>
                                    @endif
                                    @if ($wish->is_pinned)
                                        <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700">Disematkan</span>
                                    @endif
                                    @if ($wish->guest?->is_unregistered)
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600">Tamu Tanpa Kode</span>
                                    @endif
                                    <span class="text-xs text-slate-400">{{ $wish->created_at?->diffForHumans() }}</span>
                                </div>
                                <p class="mt-2 text-sm leading-relaxed text-slate-700">{{ $wish->message }}</p>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('events.wishes.toggle-visibility', [$event, $wish]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="rounded-xl px-3 py-1.5 text-xs font-semibold {{ $wish->is_visible ? 'border border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}"
                                    >
                                        {{ $wish->is_visible ? 'Sembunyikan' : 'Setujui & Tampilkan' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('events.wishes.toggle-pin', [$event, $wish]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                    >
                                        {{ $wish->is_pinned ? 'Lepas Sematan' : 'Sematkan' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('events.wishes.destroy', [$event, $wish]) }}" onsubmit="return confirm('Hapus ucapan ini permanen?')">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50"
                                    >
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($wishes->hasPages())
                    <div class="border-t border-slate-100 px-6 py-4">
                        {{ $wishes->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
