<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-bold text-slate-900">Edit Event</h1>
    </x-slot>

    <div class="mx-auto max-w-3xl rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
        <div class="mb-6 border-b border-slate-100 pb-4">
            <h2 class="text-base font-bold text-slate-900">{{ $event->name }}</h2>
            <p class="mt-1 text-sm text-slate-500">Perbarui detail mempelai, jadwal, lokasi, tema undangan, atau aturan pax acara ini.</p>
        </div>

        @include('events.partials.form', ['event' => $event])
    </div>
</x-app-layout>
