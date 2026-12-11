@php
    $appTitle = \App\Models\Setting::get('app_title');
    // Phone: five tabs. Desktop rail: the daily places by name, then settings.
    $nav = [
        ['home', 'اليوم', 'home', 'home'],
        ['quran.index', 'القرآن', 'book', 'quran.*|listen|ayah.*|mushaf|khatma*'],
        ['hifz.index', 'الحفظ', 'sprout', 'hifz.*'],
        ['adhkar.index', 'الأذكار', 'beads', 'adhkar.*|tasbih'],
        ['more', 'المزيد', 'grid', 'more|library.*|prayer|hadith.*|settings|install|audio|names*|duas|quotes|days'],
    ];
    $rail = [
        ['home', 'اليوم', 'home', 'home'],
        ['quran.index', 'القرآن', 'book', 'quran.*|listen|ayah.*|mushaf|khatma*'],
        ['hifz.index', 'الحفظ', 'sprout', 'hifz.*'],
        ['adhkar.index', 'الأذكار', 'beads', 'adhkar.*|tasbih'],
        ['prayer', 'المواقيت', 'clock', 'prayer'],
        ['audio', 'الصوتيات', 'headphones', 'audio'],
        ['library.index', 'المكتبة', 'library', 'library.*'],
        ['more', 'المزيد', 'grid', 'more|hadith.*|install|names*|duas|quotes|days'],
    ];
    $wide = View::hasSection('wide');
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl" data-size="2">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') — @endif{{ $appTitle }}</title>
    <meta name="theme-color" content="#fbf6ed" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#17130e" media="(prefers-color-scheme: dark)">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon-192.png" type="image/png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ $appTitle }}">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <script>
        // Apply text size and theme before paint to avoid a flash.
        (function () {
            try {
                var s = JSON.parse(localStorage.getItem('textSize') || '2');
                var t = JSON.parse(localStorage.getItem('theme') || '"auto"');
                document.documentElement.dataset.size = s;
                if (t === 'dark' || (t === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark');
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-dvh antialiased">
    @unless (View::hasSection('immersive'))
    {{-- Desktop rail (≥1024px), on the right in RTL --}}
    <aside class="fixed inset-y-0 start-0 z-40 hidden w-[248px] flex-col border-e border-line bg-surface px-4 py-8 lg:flex" aria-label="التنقل الرئيسي">
        <a href="{{ route('home') }}" class="mb-6 block px-3">
            <span class="font-display block text-[1.75rem] font-bold leading-tight text-ink">{{ $appTitle }}</span>
            <span class="text-sm text-muted">كراسة يومك</span>
        </a>
        <ul class="flex flex-col gap-1">
            @foreach ($rail as [$route, $label, $icon, $pattern])
                @php $active = request()->routeIs(...explode('|', $pattern)); @endphp
                <li>
                    <a href="{{ route($route) }}" @class([
                        'nav-item flex min-h-12 items-center gap-3 rounded-xl px-3 py-2.5',
                        'bg-accent-soft text-accent-text font-semibold' => $active,
                        'text-ink' => ! $active,
                    ]) @if ($active) aria-current="page" @endif>
                        <x-icon :name="$icon" :size="24" @class(['text-accent' => $active, 'text-muted' => ! $active]) />
                        {{ $label }}
                    </a>
                </li>
            @endforeach
        </ul>
        <a href="{{ route('settings') }}" @class(['nav-item mt-auto flex min-h-12 items-center gap-3 rounded-xl px-3 py-2.5', 'bg-accent-soft text-accent-text font-semibold' => request()->routeIs('settings'), 'text-muted' => ! request()->routeIs('settings')])>
            <x-icon name="sliders" :size="24" /> الإعدادات
        </a>
    </aside>
    @endunless

    <div @class(['lg:ps-[248px]' => ! View::hasSection('immersive')])>
    @hasSection('header')
        @yield('header')
    @else
        <header class="sticky top-0 z-30 border-b border-line bg-bg" style="padding-top: env(safe-area-inset-top)">
            <div @class(['mx-auto flex h-16 items-center gap-2 px-3', 'max-w-[1120px] lg:px-9' => $wide, 'max-w-2xl' => ! $wide])>
                @hasSection('back')
                    <a href="@yield('back')" class="press grid size-12 place-items-center rounded-full text-ink hover:bg-surface-2" aria-label="رجوع">
                        <x-icon name="back" />
                    </a>
                @else
                    <span class="w-2"></span>
                @endif
                <h1 class="min-w-0 flex-1 truncate text-[1.6rem]">@yield('title', $appTitle)</h1>
                @yield('header-actions')
            </div>
        </header>
    @endif

    <main @class(['mx-auto px-4 pb-nav pt-4 lg:pb-16', 'max-w-[1120px] lg:px-9 lg:pt-10' => $wide, 'max-w-2xl lg:pt-8' => ! $wide])>
        @if (session('status') && ! request()->routeIs('home'))
            <div class="mb-4 rounded-xl bg-accent-soft px-4 py-3 text-accent-text" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded-xl bg-danger-soft px-4 py-3 text-danger" role="alert">{{ session('error') }}</div>
        @endif
        @yield('content')
    </main>
    </div>

    @unless (View::hasSection('immersive'))
    {{-- Phone tab bar --}}
    <nav class="tabbar fixed inset-x-0 bottom-0 z-40 border-t border-line bg-surface lg:hidden" style="padding-bottom: max(env(safe-area-inset-bottom), 0.5rem)" aria-label="التنقل الرئيسي">
        <ul class="mx-auto grid max-w-xl grid-cols-5 px-2 pt-2">
            @foreach ($nav as [$route, $label, $icon, $pattern])
                @php $active = request()->routeIs(...explode('|', $pattern)); @endphp
                <li>
                    <a href="{{ route($route) }}" @class([
                        'tab flex flex-col items-center gap-1 py-0.5 text-[0.8rem]',
                        'text-accent-text font-semibold' => $active,
                        'text-muted' => ! $active,
                    ]) @if ($active) aria-current="page" @endif>
                        <span @class(['tab-pill grid h-8 w-16 place-items-center rounded-full', 'bg-accent-soft text-accent' => $active])>
                            <x-icon :name="$icon" :size="24" />
                        </span>
                        {{ $label }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
    @endunless
    @stack('scripts')
</body>
</html>
