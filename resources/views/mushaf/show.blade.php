@extends('layouts.app')
@section('title', 'المصحف')
@section('back', route('quran.index'))
@section('immersive', '1')

@section('header-actions')
    <button type="button" onclick="window.dispatchEvent(new Event('mushaf-tajweed'))" class="btn btn-soft size-11 min-h-11 !px-0 text-sm sm:w-auto sm:!px-3" id="tajweed-toggle" aria-label="التجويد"><x-icon name="eye" :size="20" class="sm:hidden" /><span class="hidden sm:inline">التجويد</span></button>
    <button type="button" onclick="window.dispatchEvent(new Event('mushaf-size'))" class="btn btn-soft size-11 min-h-11 !px-0 text-sm sm:w-auto sm:!px-3" id="size-toggle" aria-label="حجم الخط في المصحف"><span class="text-[1.05rem] font-semibold">أ+</span><span class="hidden sm:inline" id="size-label">ملء العرض</span></button>
    <button type="button" onclick="window.dispatchEvent(new Event('mushaf-index'))" class="btn btn-soft size-11 min-h-11 !px-0 text-sm" aria-label="الفهرس"><x-icon name="grid" :size="20" /></button>
@endsection

@section('content')
<div x-data="mushaf(@js($cfg))" @mushaf-index.window="sheet = 'index'" @waqf-closed.window="markWord = null" @mushaf-tajweed.window="toggleTajweed()" @mushaf-size.window="toggleZoom()" x-effect="document.getElementById('tajweed-toggle')?.classList.toggle('tj-on', tajweed); document.getElementById('size-toggle')?.classList.toggle('tj-on', zoom)" class="-mx-4 pb-16">

    {{-- Page (on wide screens: two facing pages, the odd page on the right as in the printed mushaf) --}}
    <div class="px-2">
        <div x-ref="page" :class="spread ? 'mushaf-spread mx-auto max-w-[78rem] gap-0' : ''">
        <template x-for="pg in view" :key="pg.n">
        <div class="mushaf-page mx-auto w-full" :class="spread ? 'max-w-[38rem] flex-1' : 'max-w-[34rem]'">
            <div class="flex items-center justify-between px-1 pb-1.5 text-sm text-muted">
                <span x-text="titleOf(pg.n)"></span>
                <span x-text="'الجزء ' + ar(metaOf(pg.n).j)"></span>
            </div>

            <div class="mushaf-frame">
                <p x-show="loading && !pg.lines.length" class="py-32 text-center text-muted">جاري تحميل صفحة المصحف…</p>
                <p x-show="error" x-cloak x-text="error" class="rounded-xl bg-saffron-soft px-4 py-3 text-center"></p>

                <div class="mushaf-lines" :class="{ 'opacity-40': loading && !turning, 'mushaf-opening': pg.n <= 2 }" dir="rtl">
                    <template x-for="(line, i) in pg.lines" :key="pg.n + '-' + i">
                        <div class="mushaf-row">
                            <div class="mushaf-line" :data-line="lineKind(line)">
                                <template x-for="(w, j) in line" :key="j">
                                    <span :style="wordStyle(w, pg)"
                                          :class="{ 'mushaf-hl': isAyah(w) && w.k === active, 'mushaf-mark-hl': markWord === pg.n + '-' + i + '-' + j, 'cursor-pointer': isAyah(w), 'mushaf-h': w.t === 'h' }"
                                          @click="isAyah(w) && select(w.k)"
                                          x-text="glyph(w)"></span>
                                </template>
                            </div>
                            {{-- Waqf marks of this line, in the outer margin (right on odd pages, left on even ones) --}}
                            <div class="mushaf-margin" :style="'order:' + (pg.n % 2 ? -1 : 1)">
                              <div class="mushaf-margin-in">
                                <template x-for="m in lineBookmarks(line, pg)" :key="'b' + m.id">
                                    <button type="button" class="mark-ribbon" @click="select(m.s + ':' + m.a)" :aria-label="'علامتك: سورة ' + m.name + ' الآية ' + ar(m.a)"><x-icon name="star" :size="12" /></button>
                                </template>
                                <div class="tj-dots" x-show="lineRules(line).length">
                                    <template x-for="r in lineRules(line)" :key="r">
                                        <button type="button" class="tj-dot" :style="'--c:' + ruleColor(r)" @click="$dispatch('tajweed', r)" :aria-label="tj.rules[r].name"></button>
                                    </template>
                                </div>
                                <template x-for="mk in lineMarks(line, pg.n + '-' + i)" :key="mk.key">
                                    <button type="button" class="waqf-chip" :class="tajweed && tajweedReady ? 'tone-waqf' : 'tone-' + waqf[mk.ch].tone"
                                            @click="markWord = mk.id; $dispatch('waqf', mk.ch)"
                                            :aria-label="'علامة ' + waqf[mk.ch].name" x-text="waqf[mk.ch].label"></button>
                                </template>
                              </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <p class="pt-1.5 text-center text-sm text-muted" x-text="ar(pg.n)"></p>
        </div>
        </template>
        </div>
        <div class="mx-auto max-w-[34rem]">

            {{-- Tajweed legend: the colours used on this page --}}
            <div x-show="tajweed && tajweedReady" x-cloak class="mt-1 flex flex-wrap justify-center gap-1.5 px-1">
                <template x-for="k in pageRules" :key="k">
                    <button type="button" @click="$dispatch('tajweed', k)" class="tj-legend" :style="'--c:' + ruleColor(k)">
                        <span class="tj-dot"></span><span x-text="tj.rules[k].name"></span>
                    </button>
                </template>
                <button type="button" @click="$dispatch('waqf', null)" class="tj-legend tone-waqf" style="--c: var(--tone)"><span class="tj-dot"></span>علامات الوقف</button>
            </div>
        </div>
        <p class="mt-1 text-center text-xs text-muted">اضغطي على أي آية لتفسيرها أو الاستماع لها · علامات الوقف على جانب الصفحة · اسحبي للتقليب</p>
    </div>

    {{-- Bottom bar: RTL — previous on the right, next on the left --}}
    <div class="fixed inset-x-0 z-30 px-3" style="bottom: max(env(safe-area-inset-bottom), 0.75rem)">
        <div class="mx-auto flex max-w-2xl items-center gap-1.5 rounded-2xl border border-line bg-surface px-2 py-2 float">
            <button @click="prev()" :disabled="page <= 1" class="grid size-12 place-items-center rounded-xl bg-surface-2 disabled:opacity-40" aria-label="الصفحة السابقة">
                <x-icon name="back" :size="20" />
            </button>
            <button @click="toggle()" class="grid size-12 shrink-0 place-items-center rounded-full bg-lapis-ink text-on-accent" :aria-label="playing ? 'إيقاف' : 'تشغيل'">
                <x-icon name="pause" x-show="playing" x-cloak />
                <x-icon name="play" x-show="!playing" />
            </button>
            <button @click="sheet = 'index'" class="min-w-0 flex-1 px-1 text-start">
                <span class="block truncate text-sm font-medium" x-text="reciters[reciter].name"></span>
                <span class="block truncate text-xs text-muted" x-text="playing && active ? keyLabel(active) : 'صفحة ' + ar(page) + ' من ٦٠٤'"></span>
            </button>
            <button @click="next()" :disabled="page >= 604" class="grid size-12 place-items-center rounded-xl bg-lapis-ink text-on-accent disabled:opacity-40" aria-label="الصفحة التالية">
                <x-icon name="forward" :size="20" />
            </button>
        </div>
    </div>

    {{-- Ayah sheet: listen + tafsir --}}
    <div x-show="sheet === 'ayah'" x-cloak class="fixed inset-0 z-50" @keydown.escape.window="closeSheet()">
        <div class="absolute inset-0 bg-black/30" @click="closeSheet()"></div>
        <section class="safe-bottom absolute inset-x-0 bottom-0 mx-auto max-h-[70dvh] max-w-2xl overflow-y-auto rounded-t-3xl bg-surface px-5 pb-8 pt-3" role="dialog" aria-modal="true" aria-label="الآية">
            <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-line"></div>
            <div class="flex items-center justify-between">
                <h2 class="font-semibold" x-text="keyLabel(sel)"></h2>
                <button @click="closeSheet()" class="grid size-10 place-items-center rounded-full hover:bg-surface-2" aria-label="إغلاق"><x-icon name="x" /></button>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <button @click="playFrom(sel)" class="btn btn-primary"><x-icon name="play" :size="20" /> استمعي</button>
                <a :href="sel ? '{{ url('/hifz/learn') }}/' + sel.split(':')[0] + '?from=' + sel.split(':')[1] : '#'" class="btn btn-soft"><x-icon name="sprout" :size="20" /> أحفظها</a>
            </div>
            {{-- Bookmark: where we stopped --}}
            <div class="mt-3 rounded-2xl bg-surface-2 px-3 py-3" x-show="sel">
                <template x-if="sel && !isMarked(+sel.split(':')[0], +sel.split(':')[1])">
                    <form @submit.prevent="saveMark(+sel.split(':')[0], +sel.split(':')[1], markNote)" class="flex gap-2">
                        <input x-model="markNote" maxlength="300" placeholder="ملاحظة (اختياري)" class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2">
                        <button class="btn btn-soft shrink-0 bg-saffron-soft"><x-icon name="star" :size="18" /> وقفتُ هنا</button>
                    </form>
                </template>
                <template x-if="sel && isMarked(+sel.split(':')[0], +sel.split(':')[1])">
                    <div class="flex items-center gap-2">
                        <x-icon name="star" :size="18" class="text-saffron" />
                        <span class="flex-1 text-sm">عليها علامة<span x-text="markOf(+sel.split(':')[0], +sel.split(':')[1])?.note ? ' — ' + markOf(+sel.split(':')[0], +sel.split(':')[1]).note : ''"></span></span>
                        <button @click="removeMark(markOf(+sel.split(':')[0], +sel.split(':')[1]))" class="text-sm text-rose">إزالة العلامة</button>
                    </div>
                </template>
            </div>
            <div class="mt-5 flex gap-2 overflow-x-auto" role="tablist">
                @foreach (['muyassar' => 'الميسّر', 'mukhtasar' => 'المختصر', 'saadi' => 'السعدي', 'tadabbur' => 'تدبّر وعمل'] as $key => $label)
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

    {{-- Index sheet: surahs, juz, page, reciter --}}
    <div x-show="sheet === 'index'" x-cloak class="fixed inset-0 z-50" @keydown.escape.window="sheet = null">
        <div class="absolute inset-0 bg-black/40" @click="sheet = null"></div>
        <section class="safe-bottom absolute inset-x-0 bottom-0 mx-auto flex max-h-[85dvh] max-w-2xl flex-col rounded-t-3xl bg-surface px-5 pt-3" role="dialog" aria-modal="true" aria-label="فهرس المصحف">
            <div class="mx-auto mb-3 h-1.5 w-12 shrink-0 rounded-full bg-line"></div>

            <label class="block shrink-0">
                <span class="text-sm text-muted">القارئ</span>
                <select x-model="reciter" @change="setReciter($event.target.value)" class="mt-1 w-full rounded-xl border border-line bg-surface-2 px-3 py-2.5">
                    <template x-for="(r, id) in reciters" :key="id">
                        <option :value="id" x-text="r.name" :selected="id === reciter"></option>
                    </template>
                </select>
            </label>

            <div class="mt-4 grid shrink-0 grid-cols-4 gap-1 rounded-xl bg-surface-2 p-1" role="tablist">
                <button role="tab" @click="tab = 'marks'" :class="tab === 'marks' ? 'bg-surface shadow-sm' : ''" class="rounded-lg py-2">علاماتي</button>
                <button role="tab" @click="tab = 'surah'" :class="tab === 'surah' ? 'bg-surface shadow-sm' : ''" class="rounded-lg py-2">السور</button>
                <button role="tab" @click="tab = 'juz'" :class="tab === 'juz' ? 'bg-surface shadow-sm' : ''" class="rounded-lg py-2">الأجزاء</button>
                <button role="tab" @click="tab = 'page'" :class="tab === 'page' ? 'bg-surface shadow-sm' : ''" class="rounded-lg py-2">صفحة</button>
            </div>

            <div class="mt-3 min-h-0 flex-1 overflow-y-auto pb-8">
                <div x-show="tab === 'surah'">
                    <input x-model="q" type="search" placeholder="ابحثي عن سورة" class="mb-2 w-full rounded-xl border border-line bg-surface-2 px-3 py-2.5">
                    <ul class="divide-y divide-line">
                        <template x-for="s in filtered" :key="s.n">
                            <li>
                                <button @click="goPage(s.page)" class="flex w-full items-center gap-3 py-2.5 text-start" :class="meta.s.includes(s.n) ? 'text-lapis font-semibold' : ''">
                                    <span class="star-badge"><span x-text="ar(s.n)"></span></span>
                                    <span class="flex-1" x-text="'سورة ' + s.name"></span>
                                    <span class="text-sm text-muted" x-text="'ص ' + ar(s.page)"></span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </div>
                <div x-show="tab === 'marks'">
                    <p x-show="!marks.length" class="py-6 text-center text-muted">لا توجد علامات بعد. اضغطي على أي آية ثم «وقفتُ هنا».</p>
                    <ul class="divide-y divide-line">
                        <template x-for="m in marks" :key="m.id">
                            <li class="flex items-center gap-2">
                                <button @click="goMark(m)" class="flex flex-1 items-center gap-3 py-2.5 text-start">
                                    <x-icon name="star" :size="18" class="text-saffron" />
                                    <span class="flex-1">
                                        <span class="block" x-text="'سورة ' + m.name + ' — الآية ' + ar(m.a)"></span>
                                        <span class="block text-sm text-muted" x-show="m.note" x-text="m.note"></span>
                                    </span>
                                    <span class="text-sm text-muted" x-text="'ص ' + ar(pageOf(m))"></span>
                                </button>
                                <button @click="removeMark(m)" class="grid size-9 place-items-center rounded-full text-muted hover:bg-surface" aria-label="حذف العلامة"><x-icon name="x" :size="16" /></button>
                            </li>
                        </template>
                    </ul>
                </div>
                <div x-show="tab === 'juz'" class="grid grid-cols-3 gap-2">
                    <template x-for="(p, j) in juz" :key="j">
                        <button @click="goPage(p)" class="rounded-xl border border-line py-3" :class="meta.j == j ? 'bg-lapis-ink text-on-accent' : 'bg-surface-2'">
                            <span class="block font-medium" x-text="'الجزء ' + ar(j)"></span>
                            <span class="text-xs opacity-70" x-text="'ص ' + ar(p)"></span>
                        </button>
                    </template>
                </div>
                <form x-show="tab === 'page'" @submit.prevent="goJump()" class="flex gap-2">
                    <input x-model="jump" inputmode="numeric" :placeholder="'من ١ إلى ٦٠٤'" class="flex-1 rounded-xl border border-line bg-surface-2 px-3 py-3 text-center text-lg" aria-label="رقم الصفحة">
                    <button class="btn btn-primary px-6">اذهبي</button>
                </form>

                <button type="button" @click="sheet = null; $dispatch('waqf', null)" class="btn btn-soft mt-5 w-full">علامات الوقف وطريقة العمل بها</button>
                <p class="mt-6 text-xs leading-6 text-muted">
                    صفحات مصحف المدينة النبوية برواية حفص عن عاصم (إصدار ١٤٤١هـ، ٦٠٤ صفحات) بخط عثمان طه، وخطوطه من مجمع الملك فهد لطباعة المصحف الشريف.
                    التلاوات من cdn.islamic.network، والتفاسير من quran.com.
                </p>
            </div>
        </section>
    </div>
    <p x-show="markSaved" x-cloak x-transition class="fixed inset-x-0 z-[70] mx-auto w-fit toast rounded-full bg-ink px-4 py-2 text-sm text-bg" style="bottom: 6rem" x-text="markSaved"></p>
</div>
<x-tajweed-sheet />
<x-waqf-sheet />
@endsection
