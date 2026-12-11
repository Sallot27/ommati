@extends('layouts.app')
@section('title', 'القرآن الكريم')
@section('header-actions')
    <a href="{{ route('listen') }}" class="btn btn-soft min-h-11 px-3 text-sm"><x-icon name="headphones" :size="20" /> استماع</a>
@endsection

@php $D = fn ($n) => \App\Services\Quran::digits($n); @endphp

@section('content')
<div x-data="quranIndex()" @keydown.escape.window="close()">
    {{-- How she reads: chosen once, changeable here --}}
    <div class="mb-4 flex items-center gap-2 text-[0.95rem]" x-show="mode" x-cloak>
        <span class="text-muted">طريقة القراءة:</span>
        <span class="font-semibold" x-text="mode === 'mushaf' ? 'صفحات المصحف' : 'السورة كاملة'"></span>
        <button type="button" @click="forget()" class="text-accent-text underline underline-offset-4">تغيير</button>
    </div>

    <div class="mb-4 grid gap-3 sm:grid-cols-2">
        <a href="{{ route('mushaf') }}" class="press card flex items-center gap-3 px-4 py-4 hover:bg-surface-2">
            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-accent-soft text-accent"><x-icon name="pages" :size="22" /></span>
            <span class="min-w-0 flex-1">
                <span class="block text-[1.1rem] font-semibold">صفحات المصحف</span>
                <span class="block truncate text-[0.95rem] text-muted">{{ $mushafPage ? 'أكملي من صفحة '.$D($mushafPage) : 'مصحف المدينة صفحة صفحة' }}</span>
            </span>
            <x-icon name="forward" :size="18" class="text-muted" />
        </a>
        @if ($lastRead)
            <a href="{{ route('quran.show', $lastRead['s']) }}?a={{ $lastRead['a'] }}" class="press card flex items-center gap-3 px-4 py-4 hover:bg-surface-2">
                <span class="grid size-11 shrink-0 place-items-center rounded-full bg-surface-2 text-ink"><x-icon name="scroll" :size="22" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-[1.1rem] font-semibold">السورة كاملة</span>
                    <span class="block truncate text-[0.95rem] text-muted">أكملي سورة {{ $lastRead['name'] }} من الآية {{ $D($lastRead['a']) }}</span>
                </span>
                <x-icon name="forward" :size="18" class="text-muted" />
            </a>
        @endif
    </div>

    @if ($bookmarks->isNotEmpty())
        @php $lastMark = $bookmarks->first(); @endphp
        <section class="card mb-4 px-4 py-3">
            <a href="{{ route('quran.show', $lastMark['s']) }}?a={{ $lastMark['a'] }}" class="flex items-center gap-3">
                <span class="mark-ribbon !h-6 !w-5"><x-icon name="star" :size="12" /></span>
                <span class="flex-1">
                    <span class="block font-semibold">علامتك المحفوظة</span>
                    <span class="text-[0.95rem] text-muted">سورة {{ $lastMark['name'] }} — الآية {{ $D($lastMark['a']) }}{{ $lastMark['note'] ? ' · '.$lastMark['note'] : '' }}</span>
                </span>
                <x-icon name="forward" :size="18" class="text-muted" />
            </a>
            @if ($bookmarks->count() > 1)
                <details class="mt-2">
                    <summary class="cursor-pointer text-[0.95rem] text-accent-text">كل علاماتك ({{ $D($bookmarks->count()) }})</summary>
                    <ul class="mt-1 divide-y divide-line">
                        @foreach ($bookmarks as $m)
                            <li class="flex items-center gap-2 py-2.5">
                                <a href="{{ route('quran.show', $m['s']) }}?a={{ $m['a'] }}" class="flex-1">
                                    سورة {{ $m['name'] }} — الآية {{ $D($m['a']) }}
                                    @if ($m['note'])<span class="block text-sm text-muted">{{ $m['note'] }}</span>@endif
                                </a>
                                <a href="{{ route('mushaf') }}?s={{ $m['s'] }}&a={{ $m['a'] }}" class="text-sm text-accent-text">في المصحف</a>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </section>
    @endif

    <label class="relative mb-2 block">
        <span class="sr-only">ابحثي عن سورة</span>
        <x-icon name="search" :size="20" class="pointer-events-none absolute start-4 top-1/2 -translate-y-1/2 text-muted" />
        <input x-model="q" type="search" placeholder="ابحثي عن سورة أو رقمها" class="w-full rounded-xl border border-line-strong bg-surface py-3.5 ps-12 pe-4 text-lg outline-none focus:border-accent">
    </label>

    <ul class="lg:columns-2 lg:gap-8">
        @foreach ($surahs as $s)
            <li class="break-inside-avoid" x-show="match(@js($s['name']), {{ $s['n'] }})">
                <a href="{{ route('quran.show', $s['n']) }}" @click.prevent="open(@js(['n' => $s['n'], 'name' => $s['name'], 'page' => $s['page'], 'count' => $s['count']]))"
                   class="press flex items-center gap-3 border-b border-line py-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-surface-2 font-semibold text-muted">{{ $D($s['n']) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-[1.1rem] font-semibold">سورة {{ $s['name'] }}</span>
                        <span class="text-[0.9rem] text-muted">{{ $s['type'] }} · {{ \App\Services\Quran::countAyat($s['count']) }}</span>
                    </span>
                    <span class="text-[0.9rem] text-muted">ص {{ $D($s['page']) }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    {{-- Choice: the printed mushaf page, or the whole surah as flowing text --}}
    <div x-show="sheet" x-cloak class="fixed inset-0 z-50 lg:start-[248px]" role="dialog" aria-modal="true" aria-labelledby="choice-title">
        <div class="absolute inset-0 bg-ink/40" x-show="sheet" x-transition:enter="fade-enter" x-transition:enter-start="fade-from" x-transition:leave="fade-leave" x-transition:leave-end="fade-from" @click="close()"></div>
        <section x-show="sheet" x-transition:enter="sheet-enter" x-transition:enter-start="sheet-from" x-transition:leave="sheet-leave" x-transition:leave-end="sheet-from"
                 class="float absolute inset-x-0 bottom-0 mx-auto max-w-lg rounded-t-3xl bg-surface px-5 pb-8 pt-3 sm:bottom-auto sm:top-1/2 sm:-translate-y-1/2 sm:rounded-3xl sm:pt-6"
                 style="padding-bottom: max(env(safe-area-inset-bottom), 2rem)">
            <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-line sm:hidden"></div>
            <h2 id="choice-title" class="text-[1.9rem]" x-text="sheet ? 'سورة ' + sheet.name : ''"></h2>
            <p class="text-muted">كيف تحبين أن تقرئي؟</p>
            <div class="mt-4 space-y-3">
                <a :href="sheet ? '/mushaf?s=' + sheet.n + '&a=1' : '#'" @click="choose('mushaf')" class="choice choice-primary">
                    <span class="choice-ic"><x-icon name="pages" :size="26" /></span>
                    <span class="flex-1">
                        <span class="block text-[1.25rem] font-semibold">صفحات المصحف</span>
                        <span class="block text-[0.95rem] opacity-90" x-text="sheet ? 'كالمصحف المطبوع · صفحة ' + ar(sheet.page) : ''"></span>
                    </span>
                </a>
                <a :href="sheet ? '/quran/' + sheet.n : '#'" @click="choose('surah')" class="choice choice-secondary">
                    <span class="choice-ic"><x-icon name="scroll" :size="24" /></span>
                    <span class="flex-1">
                        <span class="block text-[1.25rem] font-semibold">السورة كاملة</span>
                        <span class="block text-[0.95rem] text-muted">نص متصل بخط كبير · التفسير والتلاوة لكل آية</span>
                    </span>
                </a>
            </div>
            <label class="mt-4 flex min-h-12 cursor-pointer items-center gap-3">
                <input type="checkbox" x-model="remember" class="size-6 accent-[var(--accent)]">
                <span>تذكّري اختياري ولا تسأليني كل مرة</span>
            </label>
        </section>
    </div>
</div>
@endsection
