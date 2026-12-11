@extends('layouts.app')
@section('title', $category['title'])
@section('back', route('adhkar.index'))
@section('header-actions')
    <x-text-size />
@endsection

@section('content')
@php
    $D = fn ($n) => \App\Services\Quran::digits($n);
    $total = count($category['items']);
@endphp
<div x-data="adhkar(@js($category['slug']), @js(array_map(fn ($i) => ['count' => $i['count']], $category['items'])))">
    <div class="mb-4">
        <div class="flex items-center justify-between text-[0.95rem] text-muted">
            <span x-show="!finished">الذكر <span x-text="ar(i + 1)"></span> من {{ $D($total) }}</span>
            <span x-show="finished" x-cloak class="text-accent-text">أتممتِها كلها</span>
            <span>أنهيتِ <span x-text="ar(doneCount)"></span></span>
        </div>
        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-surface-2" role="progressbar" :aria-valuenow="doneCount" aria-valuemax="{{ $total }}">
            <div class="ms-0 h-full rounded-full bg-accent transition-[width] duration-300 ease-[var(--ease-out)]" :style="`width: ${progress * 100}%`"></div>
        </div>
    </div>

    @foreach ($category['items'] as $n => $z)
        <article x-show="i === {{ $n }}" x-transition:enter="dhikr-enter" x-transition:enter-start="dhikr-from" @if ($n) x-cloak @endif class="card px-5 pb-5 pt-6" aria-live="polite">
            <p class="naskh whitespace-pre-line text-center text-[1.3rem]">{{ $z['text'] }}</p>
            @if ($z['fadl'] || $z['ref'])
                <div class="mt-4 border-t border-line pt-3">
                    @if ($z['fadl'])<p class="text-[0.95rem] leading-relaxed text-muted">{{ $z['fadl'] }}</p>@endif
                    <p class="mt-1 text-sm text-gold-text">{{ $z['ref'] }} · حصن المسلم</p>
                </div>
            @endif
        </article>
    @endforeach

    {{-- The counter: one big target, then undo --}}
    <div class="mt-6 flex flex-col items-center gap-3">
        <button type="button" @click="tap()" :disabled="cur.left === 0"
                class="counter-btn grid size-44 place-content-center rounded-full bg-accent text-on-accent disabled:opacity-100"
                :class="cur.left === 0 ? '!bg-accent-soft !text-accent !shadow-none' : ''"
                :aria-label="cur.left === 0 ? 'تمّ هذا الذكر' : 'اضغطي للعدّ، المتبقي ' + cur.left">
            <template x-if="cur.left > 0">
                <span class="text-center">
                    <span class="block font-display text-[3.4rem] font-bold leading-none tabular-nums" x-text="ar(cur.count - cur.left)"></span>
                    <span class="mt-1 block text-[0.95rem]" x-text="'من ' + ar(cur.count) + ' · اضغطي'"></span>
                </span>
            </template>
            <template x-if="cur.left === 0">
                <span class="draw grid place-items-center"><x-icon name="check" :size="56" /><span class="mt-1 text-[0.95rem]">تمّ</span></span>
            </template>
        </button>

        <div class="flex items-center gap-2">
            <button type="button" @click="go(i - 1)" :disabled="i <= 0" class="press grid size-12 place-items-center rounded-full disabled:opacity-30" aria-label="الذكر السابق"><x-icon name="back" /></button>
            <button type="button" @click="undo()" :disabled="!history.length" class="btn btn-outline min-h-12 rounded-full px-4 text-[0.95rem] disabled:opacity-40"><x-icon name="undo" :size="18" /> تراجعي عن عدّة</button>
            <button type="button" @click="go(i + 1)" :disabled="i >= items.length - 1" class="press grid size-12 place-items-center rounded-full disabled:opacity-30" aria-label="الذكر التالي"><x-icon name="forward" /></button>
        </div>
        <p class="flex items-center gap-1.5 text-sm text-muted"><x-icon name="check" :size="16" class="text-accent" /> يُحفظ تقدّمك تلقائياً حتى لو أغلقتِ التطبيق</p>
    </div>

    <div x-show="finished" x-cloak x-transition.opacity class="card mt-6 px-5 py-6 text-center">
        <p class="font-display text-[2rem] font-bold">تقبّل الله منكِ</p>
        <p class="mt-1 text-muted">أتممتِ {{ $category['title'] }}</p>
        <a href="{{ route('home') }}" class="btn btn-primary mt-4">صفحة اليوم</a>
    </div>

    {{-- All adhkar of this set, to jump to any one --}}
    <details class="card group mt-6 px-5 py-3">
        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between font-semibold">كل الأذكار <x-icon name="plus" class="transition-transform duration-200 group-open:rotate-45" /></summary>
        <ol class="divide-y divide-line">
            @foreach ($category['items'] as $n => $z)
                <li>
                    <button type="button" @click="go({{ $n }})" class="flex w-full items-center gap-3 py-2.5 text-start" :class="i === {{ $n }} ? 'font-semibold text-accent-text' : ''">
                        <span class="w-7 shrink-0 text-muted">{{ $D($n + 1) }}</span>
                        <span class="naskh line-clamp-1 flex-1 !leading-normal">{{ \Illuminate\Support\Str::limit(strtok($z['text'], "\n"), 60) }}</span>
                        <x-icon name="check" :size="18" class="text-accent" x-show="items[{{ $n }}].left === 0" x-cloak />
                    </button>
                </li>
            @endforeach
        </ol>
        <button type="button" @click="reset()" class="mt-2 flex min-h-11 items-center gap-1 text-[0.95rem] text-muted"><x-icon name="refresh" :size="16" /> ابدئي من البداية</button>
    </details>
</div>
@endsection
