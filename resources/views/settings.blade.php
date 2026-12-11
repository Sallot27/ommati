@extends('layouts.app')
@section('title', 'الإعدادات')
@section('back', route('more'))

@section('content')
@php $D = fn ($n) => \App\Services\Quran::digits($n); @endphp
<div class="space-y-5">
    <form method="POST" action="{{ route('settings.update') }}" class="card px-5 py-5">
        @csrf
        <label for="name" class="font-semibold">اسمك</label>
        <div class="mt-2 flex gap-2">
            <input id="name" name="name" value="{{ old('name', $user->name) }}" minlength="2" maxlength="40" required class="min-w-0 flex-1 rounded-xl border border-line bg-surface-2 px-3 py-3 text-lg">
            <button class="btn btn-soft">حفظ</button>
        </div>
        @error('name')<p class="mt-2 text-rose">{{ $message }}</p>@enderror
        <p class="mt-2 text-sm text-muted">تقدّمك محفوظ بهذا الاسم. للدخول من جوال آخر اكتبي نفس الاسم.</p>
    </form>

    <section class="card px-5 py-5" x-data>
        <h2 class="font-semibold">حجم الخط</h2>
        <div class="mt-3 flex items-center gap-3">
            <button @click="$store.prefs.setSize($store.prefs.size - 1)" class="btn btn-soft size-14 text-lg" aria-label="تصغير الخط">أ−</button>
            <div class="flex flex-1 justify-center gap-1.5">
                <template x-for="n in 5" :key="n">
                    <span class="h-2.5 flex-1 rounded-full" :class="n <= $store.prefs.size ? 'bg-teal' : 'bg-surface-2'"></span>
                </template>
            </div>
            <button @click="$store.prefs.setSize($store.prefs.size + 1)" class="btn btn-soft size-14 text-2xl" aria-label="تكبير الخط">أ+</button>
        </div>
        <p class="quran mt-3 text-center">ٱلْحَمْدُ لِلَّهِ رَبِّ ٱلْعَٰلَمِينَ</p>

        <h2 class="mt-5 font-semibold">المظهر</h2>
        <div class="mt-2 grid grid-cols-3 gap-2">
            @foreach (['light' => 'فاتح', 'dark' => 'داكن', 'auto' => 'تلقائي'] as $k => $label)
                <button @click="$store.prefs.setTheme('{{ $k }}')" class="btn border" :class="$store.prefs.theme === '{{ $k }}' ? 'border-teal bg-teal-soft text-teal' : 'border-line bg-surface'">{{ $label }}</button>
            @endforeach
        </div>
    </section>

    <section class="card px-5 py-5" x-data="pushSettings(@js($vapid))">
        <h2 class="flex items-center gap-2 font-semibold"><x-icon name="bell" :size="20" /> التذكيرات</h2>
        <p class="mt-1 text-muted">تصلك تنبيهات بالأذكار وأوقات الصلاة وورد الحفظ على هذا الجهاز.</p>
        <ul class="mt-3 space-y-1 text-[0.95rem]">
            <li>أذكار الصباح: {{ $D($reminders['morning'] ?? '—') }}</li>
            <li>آية اليوم وحديثه: {{ $D($reminders['daily'] ?? '—') }}</li>
            <li>ورد الحفظ: {{ $D($reminders['hifz'] ?? '—') }}</li>
            <li>أذكار المساء: {{ $D($reminders['evening'] ?? '—') }}</li>
            <li>أذكار النوم: {{ $D($reminders['sleep'] ?? '—') }}</li>
            <li>ليلة الأيام المستحب صيامها: {{ $D(\App\Models\Setting::get('reminder_fasting') ?? '—') }}</li>
            <li>صباح الجمعة: {{ $D(\App\Models\Setting::get('reminder_friday') ?? '—') }}</li>
            <li>عند دخول وقت كل صلاة</li>
        </ul>

        <template x-if="!supported">
            <div class="mt-4 rounded-xl bg-saffron-soft px-4 py-3">
                <template x-if="isIOS && !standalone">
                    <p>على الآيفون: أضيفي التطبيق للشاشة الرئيسية أولاً، ثم افتحيه من الأيقونة وفعّلي التذكيرات. <a href="{{ route('install') }}" class="underline">الطريقة</a></p>
                </template>
                <template x-if="!(isIOS && !standalone)">
                    <p>هذا المتصفح لا يدعم الإشعارات.</p>
                </template>
            </div>
        </template>

        <template x-if="supported">
            <div class="mt-4 space-y-2">
                @if ($vapid)
                    <button x-show="!enabled" @click="enable()" :disabled="busy" class="btn btn-teal w-full text-lg">تفعيل التذكيرات</button>
                    <div x-show="enabled" class="grid grid-cols-2 gap-2">
                        <button @click="test()" class="btn btn-soft">إشعار تجريبي</button>
                        <button @click="disable()" :disabled="busy" class="btn btn-soft">إيقاف</button>
                    </div>
                @else
                    <p class="rounded-xl bg-saffron-soft px-4 py-3">التذكيرات غير مفعّلة في التطبيق بعد، وسيفعّلها المسؤول قريباً بإذن الله.</p>
                @endif
                <p x-show="message" x-text="message" class="text-center text-muted"></p>
            </div>
        </template>
    </section>

    {{-- Home-screen widget for iPhone (Scriptable) --}}
    <section id="widget" class="card scroll-mt-20 px-5 py-5" x-data="{ copied: false }">
        <h2 class="text-[1.4rem]">ويدجت الشاشة الرئيسية</h2>
        <p class="mt-1 text-muted">مواقيت الصلاة مع الشروق، وورد اليوم، والحفظ، والأذكار على شاشة الآيفون الرئيسية، عن طريق تطبيق <strong>Scriptable</strong> المجاني.</p>
        @if ($widgetUrl)
            <ol class="mt-3 list-inside list-decimal space-y-1.5 leading-relaxed">
                <li>نزّلي تطبيق <a href="https://apps.apple.com/app/scriptable/id1405459188" class="text-accent-text underline" rel="noopener">Scriptable</a> من متجر التطبيقات.</li>
                <li>اضغطي «انسخي الكود» هنا، ثم افتحي Scriptable واضغطي <strong>+</strong> والصقيه، وسمّيه «رفيق الطاعة».</li>
                <li>اضغطي مطولاً على الشاشة الرئيسية ← <strong>+</strong> ← Scriptable، واختاري الحجم: المتوسط للمواقيت، أو الكبير للمواقيت وأعمال اليوم.</li>
                <li>اضغطي على الويدجت ← Script: «رفيق الطاعة». للحجم الصغير اكتبي في Parameter: <code dir="ltr">prayer</code> أو <code dir="ltr">wird</code> أو <code dir="ltr">hifz</code> أو <code dir="ltr">adhkar</code>.</li>
            </ol>
            <textarea x-ref="code" readonly dir="ltr" class="mt-3 h-28 w-full rounded-xl border border-line bg-surface-2 p-3 font-mono text-xs" aria-label="كود الويدجت">{{ $widgetScript }}</textarea>
            <div class="mt-2 flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary" @click="navigator.clipboard?.writeText($refs.code.value).then(() => { copied = true; setTimeout(() => copied = false, 2500) }, () => { $refs.code.select() })">
                    <x-icon name="check" :size="20" x-show="copied" x-cloak /> <span x-text="copied ? 'تم النسخ' : 'انسخي الكود'"></span>
                </button>
                <form method="POST" action="{{ route('widget.token') }}" onsubmit="return confirm('سيتوقف الويدجت القديم حتى تلصقي الكود الجديد. هل تريدين المتابعة؟')">
                    @csrf
                    <button class="btn btn-soft">رابط جديد</button>
                </form>
            </div>
            <p class="mt-2 text-sm text-muted">الرابط داخل الكود خاص بك، لا ترسليه لأحد.</p>
        @else
            <form method="POST" action="{{ route('widget.token') }}" class="mt-3">
                @csrf
                <button class="btn btn-primary w-full">جهّزي الويدجت</button>
            </form>
        @endif
    </section>

    <form method="POST" action="{{ route('settings.update') }}" class="card space-y-4 px-5 py-5">
        @csrf
        <label class="block">
            <span class="font-semibold">القارئ المفضّل</span>
            <select name="reciter" class="mt-2 w-full rounded-xl border border-line bg-surface-2 px-3 py-3 text-lg"
                    onchange="try { localStorage.setItem('reciter', JSON.stringify(this.value)) } catch (e) {}">
                <optgroup label="آية آية (للحفظ والاستماع)">
                    @foreach ($reciters as $id => $r)
                        <option value="{{ $id }}" @selected($id === $reciter)>{{ $r['name'] }}</option>
                    @endforeach
                </optgroup>
                <optgroup label="السورة كاملة (للاستماع)">
                    @foreach ($surahReciters as $id => $r)
                        <option value="{{ $id }}" @selected($id === $reciter)>{{ $r['name'] }}</option>
                    @endforeach
                </optgroup>
            </select>
        </label>
        <p class="text-sm text-muted">هدف الحفظ اليومي يُختار من <a href="{{ route('hifz.index') }}" class="text-accent-text underline">صفحة الحفظ</a>.</p>
        <button class="btn btn-primary w-full">حفظ</button>
    </form>
    <form method="POST" action="{{ route('bye') }}" class="text-center">
        @csrf
        <button class="text-muted underline">تسجيل الخروج من هذا الجهاز</button>
    </form>
</div>
@endsection
