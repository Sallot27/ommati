{{-- Next prayer and all of today's times (sunrise included), from the shared prayerTimes component. --}}
<section class="card overflow-hidden" x-data="prayerTimes(@js($cfg))" aria-label="مواقيت الصلاة">
    <a href="{{ route('prayer') }}" class="press flex items-center gap-3 px-4 py-4 hover:bg-surface-2">
        <span class="grid size-11 shrink-0 place-items-center rounded-full bg-accent-soft text-accent"><x-icon name="clock" :size="22" /></span>
        <span class="min-w-0 flex-1" x-show="next" x-cloak>
            <span class="block text-[1.15rem] font-semibold"><span x-text="next?.name"></span> <span x-text="countdown"></span></span>
            <span class="block text-[0.95rem] text-muted"><span x-text="next ? fmt(next.time) : ''"></span> · <span x-text="place"></span></span>
        </span>
        <span class="flex-1 text-muted" x-show="!next && loading">جاري تحميل المواقيت…</span>
        <span class="flex-1 text-muted" x-show="!next && !loading" x-cloak x-text="error || 'اضغطي لتحديد مدينتك'"></span>
        <span class="shrink-0 text-[0.95rem] text-accent-text">كل المواقيت</span>
    </a>
    <template x-if="today">
        @if ($full)
            <ul class="border-t border-line px-2 py-2">
                <template x-for="key in ['Fajr','Sunrise','Dhuhr','Asr','Maghrib','Isha']" :key="key">
                    <li class="flex items-center justify-between rounded-xl px-3 py-2.5 text-[1.05rem]"
                        :class="isNext(key) ? 'bg-accent-soft font-semibold text-accent-text' : (isPast(key) ? 'text-muted' : '')">
                        <span x-text="names[key]"></span>
                        <span class="tabular-nums" x-text="fmt(today.timings[key])"></span>
                    </li>
                </template>
            </ul>
        @else
            <ol class="grid grid-cols-6 gap-1 border-t border-line px-2 py-2 text-center">
                <template x-for="key in ['Fajr','Sunrise','Dhuhr','Asr','Maghrib','Isha']" :key="key">
                    <li class="rounded-lg py-1.5" :class="isNext(key) ? 'bg-accent-soft text-accent-text' : (isPast(key) ? 'text-muted' : '')">
                        <span class="block text-[0.78rem]" x-text="names[key]"></span>
                        <span class="block text-[0.9rem] font-semibold tabular-nums" x-text="fmt(today.timings[key]).replace(/ [صم]$/, '')"></span>
                    </li>
                </template>
            </ol>
        @endif
    </template>
</section>
