@extends('layouts.app')
@section('title', 'الصوتيات')

@php
    $D = fn ($n) => \App\Services\Quran::digits($n);
    $link = fn (array $over) => route('audio', array_filter(array_merge(['type' => $type, 'topic' => $topic, 'scholar' => $scholar, 'q' => $q ?: null], $over), fn ($v) => $v !== null && $v !== ''));
    $player = [
        'last' => $lastItem ? ['id' => $lastItem->id, 'title' => $lastItem->title, 'speaker' => $lastItem->speakerName(), 'page' => $lastItem->pageUrl(), 't' => $lastPos] : null,
    ];
@endphp

@section('content')
<div x-data="lecturePlayer(@js($player))" class="space-y-4 pb-40">

    {{-- Lectures | Friday khutbas --}}
    <div class="grid grid-cols-2 gap-1 rounded-2xl bg-surface-2 p-1" role="tablist">
        @foreach ($types as $key => $label)
            <a href="{{ route('audio', ['type' => $key]) }}" role="tab" aria-selected="{{ $type === $key ? 'true' : 'false' }}"
               class="rounded-xl py-2.5 text-center font-medium {{ $type === $key ? 'bg-surface shadow-sm' : 'text-muted' }}">{{ $label }}</a>
        @endforeach
    </div>

    @if ($lastItem)
        <button type="button" x-show="!current" @click="resume()" class="flex w-full items-center gap-3 rounded-2xl border border-saffron/40 bg-saffron-soft px-4 py-3 text-start">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-lapis-ink text-white dark:text-[#0f1823]"><x-icon name="play" :size="18" /></span>
            <span class="min-w-0 flex-1">
                <span class="block font-semibold">أكملي الاستماع</span>
                <span class="block truncate text-sm text-muted">{{ $lastItem->title }} — {{ $lastItem->speakerName() }}</span>
            </span>
        </button>
    @endif

    {{-- Scholars (lectures are from these scholars only) --}}
    @if ($type === 'lecture')
        <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1" aria-label="المشايخ">
            <a href="{{ $link(['scholar' => null]) }}" class="chip shrink-0 px-4 py-1.5 {{ $scholar ? 'bg-surface-2' : 'bg-lapis-ink text-white dark:text-[#0f1823]' }}">كل المشايخ</a>
            @foreach ($scholars as $key => $s)
                <a href="{{ $link(['scholar' => $key]) }}" class="chip shrink-0 px-4 py-1.5 {{ $scholar === $key ? 'bg-lapis-ink text-white dark:text-[#0f1823]' : 'bg-surface-2' }}">{{ $s['name'] }}</a>
            @endforeach
        </div>
    @endif

    {{-- Topics --}}
    <div>
        <h2 class="mb-2 text-sm font-semibold text-muted">المحاور</h2>
        <div class="flex flex-wrap gap-2">
            <a href="{{ $link(['topic' => null]) }}" class="chip px-3.5 py-1.5 {{ $topic ? 'bg-surface-2' : 'bg-teal text-white' }}">الكل</a>
            @foreach ($topics as $key => $name)
                @if (($counts[$key] ?? 0) > 0 || $topic === $key)
                    <a href="{{ $link(['topic' => $key]) }}" class="chip px-3.5 py-1.5 {{ $topic === $key ? 'bg-teal text-white' : 'bg-surface-2' }}">
                        {{ $name }} <span class="text-xs opacity-70">{{ $D($counts[$key] ?? 0) }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    </div>

    <form method="GET" action="{{ route('audio') }}" class="flex gap-2">
        <input type="hidden" name="type" value="{{ $type }}">
        @if ($topic)<input type="hidden" name="topic" value="{{ $topic }}">@endif
        @if ($scholar)<input type="hidden" name="scholar" value="{{ $scholar }}">@endif
        <input name="q" value="{{ $q }}" type="search" placeholder="ابحثي بعنوان المحاضرة" class="min-w-0 flex-1 rounded-xl border border-line bg-surface-2 px-3 py-2.5">
        <button class="btn btn-soft px-4" aria-label="بحث"><x-icon name="search" :size="20" /></button>
    </form>

    @if ($empty)
        <div class="rounded-2xl bg-surface-2 px-5 py-6 text-center">
            <p class="font-medium">جاري جلب الصوتيات من موقع مداد…</p>
            <p class="mt-1 text-sm text-muted">حدّثي الصفحة بعد دقيقة أو دقيقتين.</p>
            <a href="{{ request()->fullUrl() }}" class="btn btn-soft mt-3">تحديث الصفحة</a>
        </div>
    @elseif ($items->isEmpty())
        <p class="py-8 text-center text-muted">لا توجد مواد بهذا الاختيار.</p>
    @else
        <ul class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-surface">
            @foreach ($items as $item)
                @php $data = ['id' => $item->id, 'title' => $item->title, 'speaker' => $item->speakerName(), 'page' => $item->pageUrl()]; @endphp
                <li>
                    <button type="button" @click="play(@js($data))" class="flex w-full items-center gap-3 px-4 py-3 text-start hover:bg-surface-2"
                            :class="current && current.id === {{ $item->id }} ? 'bg-saffron-soft' : ''">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface-2 text-teal">
                            <x-icon name="pause" :size="18" x-show="current && current.id === {{ $item->id }} && playing" x-cloak />
                            <x-icon name="play" :size="18" x-show="!(current && current.id === {{ $item->id }} && playing)" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium leading-snug">{{ $item->title }}</span>
                            <span class="block text-sm text-muted">
                                {{ $item->speakerName() }}
                                · {{ $item->topicName() }}
                                @if ($item->category && $item->category !== $item->topicName()) · {{ $item->category }} @endif
                            </span>
                        </span>
                    </button>
                </li>
            @endforeach
        </ul>
        <div class="flex items-center justify-between gap-2">
            @if ($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}" class="btn btn-soft">السابق</a>@else<span></span>@endif
            <span class="text-sm text-muted">صفحة {{ $D($items->currentPage()) }} من {{ $D($items->lastPage()) }}</span>
            @if ($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}" class="btn btn-soft">التالي</a>@else<span></span>@endif
        </div>
    @endif

    <p class="text-center text-xs text-muted">المواد الصوتية من <a href="https://midad.com" target="_blank" rel="noopener" class="underline">موقع مداد</a>، جزى الله القائمين عليه خيراً.</p>

    {{-- Player --}}
    <div x-show="current" x-cloak class="fixed inset-x-0 z-30 px-3" style="bottom: calc(5.4rem + env(safe-area-inset-bottom))">
        <div class="mx-auto max-w-2xl rounded-2xl border border-line bg-surface px-3 py-2.5 shadow-lg shadow-black/10">
            <div class="flex items-center gap-2">
                <button @click="toggle()" class="grid size-12 shrink-0 place-items-center rounded-full bg-lapis-ink text-white disabled:opacity-50 dark:text-[#0f1823]" :disabled="loading" :aria-label="playing ? 'إيقاف' : 'تشغيل'">
                    <x-icon name="pause" x-show="playing" x-cloak />
                    <x-icon name="play" x-show="!playing" />
                </button>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold" x-text="current?.title"></p>
                    <p class="truncate text-xs text-muted" x-text="loading ? 'جاري التحميل…' : (error || current?.speaker)"></p>
                </div>
                <button @click="skip(-15)" class="grid size-10 place-items-center rounded-full bg-surface-2 text-xs" aria-label="رجوع ١٥ ثانية">-١٥</button>
                <button @click="skip(30)" class="grid size-10 place-items-center rounded-full bg-surface-2 text-xs" aria-label="تقديم ٣٠ ثانية">+٣٠</button>
                <button @click="cycleRate()" class="grid h-10 min-w-10 place-items-center rounded-full bg-surface-2 px-2 text-xs" aria-label="سرعة التشغيل" x-text="ar(rate) + '×'"></button>
            </div>
            <div class="mt-1.5 flex items-center gap-2 text-xs text-muted" dir="ltr">
                <span x-text="clock(time)" class="w-12"></span>
                <input type="range" min="0" :max="duration || 0" step="1" :value="time" @input="seek($event.target.value)" class="flex-1 accent-[var(--teal)]" aria-label="موضع الاستماع">
                <span x-text="clock(duration)" class="w-12 text-end"></span>
            </div>
            <p x-show="error" class="mt-1 text-center text-xs"><a :href="current?.page" target="_blank" rel="noopener" class="underline">استمعي من صفحة المحاضرة في مداد</a></p>
        </div>
    </div>
</div>
@endsection
