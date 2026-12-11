@extends('layouts.app')
@section('wide', '1')

@php
    $Q = \App\Services\Quran::class;
    $D = fn ($n) => $Q::digits($n);
    $prayerCfg = ['lat' => (float) $user->pref('location_lat'), 'lng' => (float) $user->pref('location_lng'), 'place' => $user->pref('location_name')];
    $line = collect($lines)->keyBy('key');
    $done = fn ($k) => (bool) ($line[$k]['done'] ?? false);

    // [label, href, tone, height(px), width(px), sub, done, ribbon]
    $shelves = [
        ['رف القرآن', $place ? 'أكملي: '.$place['title'] : 'اختاري سورة وابدئي', [
            ['المصحف', route('mushaf'), 'green', 176, 66, $mushafPage ? 'ص '.$D($mushafPage) : null, false, $mushafPage > 0],
            ['السورة كاملة', route('quran.index'), 'sand', 158, 60, null, false, false],
            ['الختمة', $hasKhatma ? route('khatma.read') : route('khatma'), 'gold', 168, 58, null, $done('quran'), false],
            ['التلاوات', route('listen'), 'ink', 150, 56, null, false, false],
            ['العلامات', route('quran.index'), 'stone', 140, 52, $bookmarks ? $D($bookmarks) : null, false, false],
        ]],
        ['رف الحفظ والأذكار', $memorized ? 'حفظتِ '.$Q::countAyat($memorized) : 'ابدئي بما تيسّر', [
            ['الحفظ', route('hifz.index'), 'deep', 172, 66, 'بلا حد', $done('hifz'), false],
            ['المراجعة', route('hifz.review'), 'sage', 152, 56, $due ? $D($due) : null, false, false],
            ['الصباح', route('adhkar.show', 'morning'), 'cream', 160, 58, null, $done('morning'), false],
            ['المساء', route('adhkar.show', 'evening'), 'gold', 166, 60, null, $done('evening'), false],
            ['السبحة', route('tasbih'), 'brown', 144, 54, null, false, false],
        ]],
        ['رف العلم', 'سورة '.$ayah['surah'], [
            ['آية اليوم', route('ayah.today'), 'sand', 166, 62, null, $done('ayah'), false],
            ['حديث اليوم', route('hadith.today'), 'green', 156, 60, null, $done('hadith'), false],
            ['الأسماء', route('names'), 'brown', 170, 58, null, false, false],
            ['الأدعية', route('duas'), 'stone', 148, 54, null, false, false],
            ['المكتبة', route('library.index'), 'ink', 160, 58, null, false, false],
        ]],
    ];
@endphp

@section('header')
<div style="padding-top: env(safe-area-inset-top)"></div>
@endsection

@section('content')
<div class="stagger space-y-6 pt-4 lg:space-y-8 lg:pt-2">
    <header class="flex items-start gap-3">
        <div class="min-w-0 flex-1">
            <p class="font-display text-[1.3rem] font-semibold leading-snug text-gold-text">{{ now()->locale('ar')->translatedFormat('l') }} {{ $hijri }}</p>
            <h1 class="mt-0.5 text-[2.25rem] leading-tight lg:text-[2.6rem]">{{ $greeting }}@unless ($user->is_admin) يا {{ $user->name }}@endunless</h1>
            @if (session('status'))<p class="mt-1 text-accent-text" role="status">{{ session('status') }}</p>@endif
        </div>
        <a href="{{ route('settings') }}" class="press grid size-12 shrink-0 place-items-center rounded-full text-muted hover:bg-surface-2 lg:hidden" aria-label="الإعدادات">
            <x-icon name="sliders" />
        </a>
    </header>

    @if ($user->is_admin)
        {{-- Signed in with the admin account (from the control panel), not as a reader --}}
        <div class="card flex flex-wrap items-center gap-3 px-4 py-3" role="note">
            <p class="min-w-0 flex-1 text-[0.95rem] text-muted">أنت داخل بحساب لوحة التحكم. لتجربة التطبيق مثل عمتك سجّل الخروج وادخل باسم.</p>
            <form method="POST" action="{{ route('bye') }}">@csrf<button class="btn btn-outline min-h-11 text-sm">تسجيل الخروج</button></form>
        </div>
    @endif

    {{-- Today: the next prayer and the day's work, like a bookmark slipped in the shelf --}}
    <section class="card px-4 py-3" aria-label="اليوم">
        <a href="{{ route('prayer') }}" class="press flex items-center gap-3 rounded-xl py-1" x-data="prayerTimes(@js($prayerCfg))">
            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-accent-soft text-accent"><x-icon name="clock" :size="22" /></span>
            <span class="min-w-0 flex-1">
                <span class="block text-[1.15rem] font-semibold" x-show="next" x-cloak><span x-text="next?.name"></span> <span x-text="countdown"></span></span>
                <span class="block truncate text-[0.9rem] text-muted" x-show="next && today" x-cloak>
                    <span x-text="next ? fmt(next.time) : ''"></span><template x-if="next && next.key !== 'Fajr'"><span> · الفجر <span x-text="today ? fmt(today.timings.Fajr).replace(/ [صم]$/, '') : ''"></span></span></template> · الشروق <span x-text="today ? fmt(today.timings.Sunrise).replace(/ [صم]$/, '') : ''"></span>
                </span>
                <span class="block text-muted" x-show="!next" x-text="loading ? 'جاري تحميل المواقيت…' : (error || 'اضغطي لتحديد مدينتك')"></span>
            </span>
            <span class="hidden shrink-0 text-[0.95rem] text-accent-text sm:inline">كل المواقيت</span>
            <x-icon name="forward" :size="18" class="shrink-0 text-muted sm:hidden" />
        </a>
        <hr class="my-2.5 border-line">
        <ul class="flex flex-wrap gap-2" aria-label="أعمال اليوم">
            @foreach ($lines as $l)
                @php $now = ($l['active'] ?? false) && ! $l['done']; @endphp
                <li>
                    <a href="{{ $l['href'] }}" @class([
                        'press inline-flex min-h-11 items-center gap-1.5 rounded-full px-3.5 text-[0.95rem]',
                        'bg-accent-soft text-accent-text' => $l['done'],
                        'bg-surface text-accent-text font-semibold ring-[1.5px] ring-accent' => $now,
                        'bg-surface-2 text-ink' => ! $l['done'] && ! $now,
                    ]) @if ($now) aria-current="step" @endif title="{{ $l['sub'] }}">
                        @if ($l['done'])
                            <x-icon name="check" :size="16" /><span class="sr-only">تمّ:</span>
                        @else
                            <span @class(['size-2.5 rounded-full border-[1.6px]', 'border-accent' => $now, 'border-line-strong' => ! $now])></span>
                        @endif
                        {{ $l['title'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- The shelves (a bookcase of three on wide screens) --}}
    <div class="grid grid-cols-1 gap-7 lg:grid-cols-3 lg:gap-6 [&>*]:min-w-0">
        @foreach ($shelves as $si => [$title, $sub, $books])
            <section class="shelf" aria-labelledby="shelf-{{ $si }}" style="--s: {{ $si }}">
                <div class="flex items-baseline gap-3 pb-1.5">
                    <h2 id="shelf-{{ $si }}" class="flex-1 text-[1.6rem]">{{ $title }}</h2>
                    <span class="min-w-0 truncate text-sm text-muted">{{ $sub }}</span>
                </div>
                <ul class="shelf-books">
                    @foreach ($books as $bi => [$label, $href, $tone, $h, $w, $bsub, $bdone, $ribbon])
                        <li>
                            <a href="{{ $href }}" class="book sp-{{ $tone }}" style="--h: {{ $h }}px; --w: {{ $w }}px; --i: {{ $bi }}"
                               aria-label="{{ $label }}{{ $bsub ? ' — '.$bsub : '' }}{{ $bdone ? ' — تمّ اليوم' : '' }}">
                                @if ($ribbon)<span class="book-ribbon" aria-hidden="true"></span>@endif
                                @if ($bsub)<span class="book-sub" aria-hidden="true">{{ $bsub }}</span>@endif
                                <span class="book-title" aria-hidden="true">{{ $label }}</span>
                                @if ($bdone)<span class="book-done" aria-hidden="true"><x-icon name="check" :size="13" /></span>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>
                <div class="shelf-board" aria-hidden="true"></div>
            </section>
        @endforeach
    </div>

    @foreach ($occasions as $o)
        <a href="{{ route('days') }}" class="press card flex items-center gap-4 px-4 py-4 hover:bg-surface-2">
            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-gold-soft text-gold-text"><x-icon :name="$o['icon']" :size="22" /></span>
            <span class="flex-1">
                <span class="block text-[1.1rem] font-semibold">{{ $o['title'] }}</span>
                <span class="text-muted">{{ $o['sub'] }}</span>
            </span>
            <x-icon name="forward" :size="18" class="text-muted" />
        </a>
    @endforeach

    @if ($message)
        <section class="card px-4 py-4">
            <p class="text-sm text-gold-text">رسالة {{ $message->from_name ? 'من '.$message->from_name : 'لكِ' }}</p>
            <p class="mt-1 whitespace-pre-line text-[1.1rem] leading-relaxed">{{ $message->body }}</p>
        </section>
    @endif
</div>
@endsection
