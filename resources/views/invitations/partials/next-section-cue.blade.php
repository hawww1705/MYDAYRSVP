@if ($nextSectionKey)
    <div class="pt-6 text-center">
        <a
            href="#section-{{ $nextSectionKey }}"
            @click.prevent="scrollToSectionById('section-{{ $nextSectionKey }}')"
            class="inline-flex flex-col items-center gap-1 text-[10px] font-semibold uppercase tracking-[0.24em] {{ $nextArrowClass }}"
        >
            <span>Lanjut</span>
            <span aria-hidden="true">&darr;</span>
        </a>
    </div>
@else
    <div aria-hidden="true"></div>
@endif
