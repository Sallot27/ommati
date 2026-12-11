@extends('layouts.app')
@section('wide', '1')

@php
    $D = fn ($n) => \App\Services\Quran::digits($n);
    $doneCount = collect($lines)->where('done', true)->count();
    $prayerCfg = ['lat' => (float) $user->pref('location_lat'), 'lng' => (float) $user->pref('location_lng'), 'place' => $user->pref('location_name')];
@endphp

@section('header')
<div style="padding-top: env(safe-area-inset-top)"></div>
@endsection

@section('content')
<div class="stagger space-y-6 pt-4 lg:space-y-8 lg:pt-2">
    {{-- Date and greeting: the head of today's page --}}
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

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_380px] lg:items-start lg:gap-8 [&>*]:min-w-0">
        {{-- Primary column (right in RTL) --}}
        <div class="space-y-6">
            {{-- Next prayer: on phones it sits above the day's lines --}}
            <div class="lg:hidden">@include('partials.prayer-card', ['cfg' => $prayerCfg, 'full' => false])</div>

            {{-- «صفحة اليوم»: ruled lines with a green tick in the margin --}}
            <section aria-labelledby="today-title">
                <div class="flex items-center gap-3 pb-2">
                    <h2 id="today-title" class="flex-1 text-[1.65rem]">أعمال اليوم</h2>
                    <span class="sr-only">{{ $D($doneCount) }} من {{ $D(count($lines)) }}</span>
                    <ol class="flex items-center gap-1" aria-label="الأيام السبعة الماضية">
                        @foreach (array_reverse($week) as $d)
                            <li @class(['week-sq', 'on' => $d['on'], 'today' => $d['today']]) title="{{ $d['label'] }}{{ $d['on'] ? ' ✓' : '' }}"></li>
                        @endforeach
                    </ol>
                </div>
                <hr class="rule-gold">
                <ul>
                    @foreach ($lines as $l)
                        <li>
                            <a href="{{ $l['href'] }}" @class(['ruled-line press', 'is-done' => $l['done'], 'is-active' => $l['active'] ?? false])
                               @if ($l['active'] ?? false) aria-current="step" @endif>
                                <span class="line-icon"><x-icon :name="$l['icon']" :size="22" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="line-title block text-[1.15rem] font-semibold leading-snug">{{ $l['title'] }}</span>
                                    <span @class(['block truncate text-[0.95rem]', 'text-accent-text' => $l['done'] || ($l['active'] ?? false), 'text-muted' => ! $l['done'] && ! ($l['active'] ?? false)])>
                                        @if (($l['active'] ?? false) && ! $l['done'])<span class="font-semibold">الآن · </span>@endif{{ $l['sub'] }}
                                    </span>
                                </span>
                                <span class="margin-check" aria-label="{{ $l['done'] ? 'تمّ' : 'لم يتمّ بعد' }}">
                                    @if ($l['done'])<x-icon name="check" :size="20" />@endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if ($doneCount === count($lines))
                    <p class="pt-3 text-center text-accent-text">ما شاء الله، أتممتِ أعمال اليوم كلها. تقبّل الله منكِ</p>
                @endif
            </section>

            @if ($place)
                <section class="card flex flex-col gap-3 px-4 py-4">
                    <p class="text-sm text-muted">أكملي من حيث توقفتِ</p>
                    <div class="flex items-center gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[1.15rem] font-semibold">{{ $place['title'] }}</p>
                            <p class="text-[0.95rem] text-muted">{{ $place['sub'] }}</p>
                        </div>
                        <a href="{{ $place['href'] }}" class="btn btn-primary px-6 text-lg">أكملي</a>
                    </div>
                </section>
            @endif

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

        {{-- Secondary column (left in RTL) --}}
        <div class="space-y-6">
            <div class="hidden lg:block">@include('partials.prayer-card', ['cfg' => $prayerCfg, 'full' => true])</div>

            <a href="{{ route('ayah.today') }}" class="press card block px-4 pb-4 pt-4 hover:bg-surface-2">
                <span class="flex items-center justify-between text-sm">
                    <span class="text-gold-text">آية اليوم</span>
                    <span class="text-muted">{{ $ayah['surah'] }} {{ $D($ayah['from']) }}</span>
                </span>
                <p class="quran mt-2 text-center">{{ $ayah['text'] }}<span class="ayah-no">{{ $D($ayah['from']) }}</span>@if ($ayah['to'] > $ayah['from']) … @endif</p>
                <span class="mt-1 flex items-center gap-1 text-[0.95rem] text-accent-text">التفسير وكيف أعمل بها <x-icon name="forward" :size="16" /></span>
            </a>

            @if ($nameOfDay)
                <a href="{{ route('names.show', $nameOfDay['index']) }}" class="press card flex items-center gap-4 px-4 py-4 hover:bg-surface-2">
                    <span class="flex-1">
                        <span class="block text-sm text-gold-text">من أسماء الله الحسنى</span>
                        <span class="quran block text-[1.9rem] leading-snug">{{ $nameOfDay['name'] }}</span>
                    </span>
                    <span class="flex items-center gap-1 text-[0.95rem] text-accent-text">تأمّلي معناه <x-icon name="forward" :size="16" /></span>
                </a>
            @elseif ($quote)
                <a href="{{ route('quotes') }}" class="block">
                    <x-quote :q="$quote" :imams="$quoteImams" :surah-name="fn ($n) => app(\App\Services\Quran::class)->surah($n)['name']" label="من كلام الأئمة" />
                </a>
            @endif
        </div>
    </div>
</div>
@endsection
