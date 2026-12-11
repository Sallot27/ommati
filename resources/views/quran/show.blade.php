@extends('layouts.app')
@section('title', 'سورة '.$surah['name'])
@section('back', route('quran.index'))
@section('header-actions')
    <x-text-size />
    <a href="{{ route('mushaf') }}?s={{ $surah['n'] }}&a=1" class="btn btn-soft min-h-11 px-3 text-sm" title="صفحات المصحف"><x-icon name="book" :size="20" /><span class="hidden sm:inline">صفحات المصحف</span></a>
@endsection

@section('content')
@php $D = fn ($n) => \App\Services\Quran::digits($n); @endphp
<div class="pb-20" x-data="quranReader({{ $surah['n'] }}, @js($reciter), {{ (int) request('a') ?: 'null' }}, {{ request()->boolean('play') ? 'true' : 'false' }}, @js($bookmarks))">

    <div class="mb-4 text-center">
        <p class="text-muted">{{ $surah['type'] }} · {{ \App\Services\Quran::countAyat($surah['count']) }} · الصفحة {{ $D($surah['pages'][0]) }}</p>
        @if (! in_array($surah['n'], [1, 9]))
            <p class="quran mt-3 text-center">بِسۡمِ ٱللَّهِ ٱلرَّحۡمَٰنِ ٱلرَّحِيمِ</p>
        @endif
    </div>

    {{-- Bookmarks in this surah: jump back to where she stopped --}}
    <div x-show="marks.length" x-cloak class="mb-3 flex flex-wrap items-center gap-2">
        <span class="text-sm text-muted">علاماتك:</span>
        <template x-for="m in marks" :key="m.id">
            <a :href="'#a-' + m.a" @click.prevent="document.getElementById('a-' + m.a)?.scrollIntoView({ behavior: 'smooth', block: 'center' })"
               class="chip inline-flex items-center gap-1 bg-saffron-soft px-3 py-1 text-sm"><x-icon name="star" :size="14" /> الآية <span x-text="ar(m.a)"></span></a>
        </template>
    </div>

    <div class="flex items-center justify-between gap-2">
        <p class="text-sm text-muted">اضغطي على أي آية لسماعها أو تفسيرها، وعلى الكلمة المسطَّرة لمعرفة علامة الوقف.</p>
        <button type="button" @click="$dispatch('waqf', null)" class="btn btn-soft min-h-9 shrink-0 px-3 text-sm">علامات الوقف</button>
    </div>

    <article class="quran mt-2 text-justify" style="text-align-last: center">
        @foreach ($surah['ayahs'] as $i => $text)
            <span id="a-{{ $i + 1 }}" role="button" tabindex="0"
                  @click="openSheet({{ $i + 1 }})" @keydown.enter="openSheet({{ $i + 1 }})"
                  :class="current === {{ $i + 1 }} ? 'bg-saffron-soft rounded-lg' : (sheet === {{ $i + 1 }} ? 'bg-surface-2 rounded-lg' : '')"
                  class="cursor-pointer scroll-mt-28 transition-colors">{!! \App\Services\Quran::waqfHtml($text) !!}<span class="ayah-no">{{ $D($i + 1) }}</span><span x-show="isMarked({{ $surah['n'] }}, {{ $i + 1 }})" x-cloak class="ayah-mark" title="علامة"><x-icon name="star" :size="16" /></span></span>
        @endforeach
    </article>

    {{-- RTL, as in the mushaf: the previous surah on the right, the next on the left --}}
    <nav class="mt-8 flex gap-3" aria-label="السور">
        @if ($prev)
            <a href="{{ route('quran.show', $prev['n']) }}" class="btn btn-soft flex-1"><x-icon name="back" :size="18" /> السابقة: {{ $prev['name'] }}</a>
        @endif
        @if ($next)
            <a href="{{ route('quran.show', $next['n']) }}" class="btn btn-soft flex-1">التالية: {{ $next['name'] }} <x-icon name="forward" :size="18" /></a>
        @endif
    </nav>

    {{-- Player bar --}}
    <div class="fixed inset-x-0 z-30 px-3 lg:ps-[calc(248px+0.75rem)] lg:!bottom-6" style="bottom: calc(5.4rem + env(safe-area-inset-bottom))">
        <div class="float mx-auto flex max-w-2xl items-center gap-2 rounded-2xl border border-line bg-surface px-3 py-2">
            <button @click="toggle()" class="grid size-12 shrink-0 place-items-center rounded-full bg-lapis-ink text-on-accent" :aria-label="playing ? 'إيقاف' : 'تشغيل'">
                <x-icon name="pause" x-show="playing" x-cloak />
                <x-icon name="play" x-show="!playing" />
            </button>
            <div class="min-w-0 flex-1">
                <select x-model="reciter" @change="setReciter($event.target.value)" class="w-full truncate bg-transparent text-sm font-medium outline-none" aria-label="القارئ">
                    <optgroup label="آية آية">
                        @foreach ($reciters as $id => $r)
                            <option value="{{ $id }}">{{ $r['name'] }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="السورة كاملة">
                        @foreach ($surahReciters as $id => $r)
                            <option value="{{ $id }}">{{ $r['name'] }}{{ in_array($surah['n'], \App\Services\Quran::surahsFor($id), true) ? '' : ' (غير متوفرة)' }}</option>
                        @endforeach
                    </optgroup>
                </select>
                <p class="text-xs text-muted" x-text="notice || (current ? 'الآية ' + ar(current) : (playing ? 'السورة كاملة' : 'اضغطي للاستماع من البداية'))"></p>
            </div>
            <label class="flex items-center gap-1 text-sm text-muted">
                <x-icon name="repeat" :size="18" />
                <select x-model.number="repeat" class="bg-transparent outline-none" aria-label="تكرار كل آية">
                    <option value="1">١</option><option value="2">٢</option><option value="3">٣</option><option value="5">٥</option><option value="10">١٠</option>
                </select>
            </label>
        </div>
    </div>

    {{-- Ayah sheet --}}
    <div x-show="sheet" x-cloak class="fixed inset-0 z-50" @keydown.escape.window="sheet = null">
        <div class="absolute inset-0 bg-black/40" @click="sheet = null"></div>
        <section class="absolute inset-x-0 bottom-0 mx-auto max-h-[85dvh] max-w-2xl overflow-y-auto rounded-t-3xl bg-surface px-5 pb-8 pt-3 safe-bottom"
                 x-show="sheet" x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-full" role="dialog" aria-modal="true" aria-label="الآية">
            <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-line"></div>
            <div class="flex items-center justify-between">
                <h2 class="font-semibold">سورة {{ $surah['name'] }} — الآية <span x-text="ar(sheet)"></span></h2>
                <button @click="sheet = null" class="grid size-10 place-items-center rounded-full hover:bg-surface-2" aria-label="إغلاق"><x-icon name="x" /></button>
            </div>
            <div class="mt-3 grid grid-cols-3 gap-2">
                <button @click="playFrom(sheet); sheet = null" class="btn btn-primary"><x-icon name="play" :size="20" /> استمعي</button>
                <a :href="'{{ route('hifz.learn', $surah['n']) }}?from=' + sheet" class="btn btn-soft"><x-icon name="sprout" :size="20" /> أحفظها</a>
                <a :href="'{{ route('mushaf') }}?s={{ $surah['n'] }}&a=' + sheet" class="btn btn-soft"><x-icon name="book" :size="20" /> في المصحف</a>
            </div>
            {{-- Bookmark: where we stopped --}}
            <div class="mt-3 rounded-2xl bg-surface-2 px-3 py-3">
                <template x-if="!isMarked({{ $surah['n'] }}, sheet)">
                    <form @submit.prevent="saveMark({{ $surah['n'] }}, sheet, markNote)" class="flex gap-2">
                        <input x-model="markNote" maxlength="300" placeholder="ملاحظة (اختياري)" class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2">
                        <button class="btn btn-soft shrink-0 bg-saffron-soft"><x-icon name="star" :size="18" /> وقفتُ هنا</button>
                    </form>
                </template>
                <template x-if="isMarked({{ $surah['n'] }}, sheet)">
                    <div class="flex items-center gap-2">
                        <x-icon name="star" :size="18" class="text-saffron" />
                        <span class="flex-1 text-sm">عليها علامة<span x-show="markOf({{ $surah['n'] }}, sheet)?.note" x-text="' — ' + (markOf({{ $surah['n'] }}, sheet)?.note || '')"></span></span>
                        <button @click="removeMark(markOf({{ $surah['n'] }}, sheet))" class="text-sm text-rose">إزالة العلامة</button>
                    </div>
                </template>
            </div>

            <div class="mt-5 flex gap-2 overflow-x-auto" role="tablist">
                @foreach (['muyassar' => 'الميسّر', 'mukhtasar' => 'المختصر', 'saadi' => 'السعدي'] as $key => $label)
                    <button role="tab" @click="tafsirSource = '{{ $key }}'; loadTafsir()"
                            :aria-selected="tafsirSource === '{{ $key }}'"
                            :class="tafsirSource === '{{ $key }}' ? 'bg-lapis-ink text-on-accent' : 'bg-surface-2'"
                            class="chip shrink-0 px-4 py-1.5">{{ $label }}</button>
                @endforeach
            </div>
            <div class="naskh mt-3 min-h-24 text-[1.08rem]">
                <p x-show="tafsirLoading" class="text-muted">جاري تحميل التفسير…</p>
                <p x-show="!tafsirLoading" x-text="tafsirText" class="whitespace-pre-line"></p>
            </div>
        </section>
    </div>
    <p x-show="markSaved" x-cloak x-transition class="fixed inset-x-0 z-[70] mx-auto w-fit toast rounded-full bg-ink px-4 py-2 text-sm text-bg" style="bottom: 7rem" x-text="markSaved"></p>
</div>
    <x-waqf-sheet />
@endsection
