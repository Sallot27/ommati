@extends('layouts.app')
@section('title', 'المزيد')

@section('content')
@php
$groups = [
    'القرآن والحديث' => [
        [route('khatma'), 'book', 'ورد الختمة', 'اختمي القرآن بورد يومي'],
        [route('listen'), 'headphones', 'التلاوات', 'استماع لكبار القراء'],
        [route('ayah.today'), 'book', 'آية اليوم', 'التفسير وكيف نعمل بها'],
        [route('hadith.today'), 'quote', 'حديث اليوم', 'الشرح والفوائد العملية'],
        [route('hadith.saved'), 'heart', 'الأحاديث المحفوظة', 'وأحاديث الأيام الماضية'],
        [route('duas'), 'heart', 'أدعية من القرآن', 'أدعية الأنبياء والصالحين'],
    ],
    'علم وتأمّل' => [
        [route('names'), 'sun', 'أسماء الله الحسنى', 'مع آياتها وتفسيرها'],
        [route('quotes'), 'quote', 'من كلام الأئمة', 'ابن تيمية وابن القيم والسعدي وغيرهم'],
        [route('audio'), 'mic', 'الصوتيات', 'محاضرات وخطب الجمعة لكبار العلماء'],
        [route('library.index'), 'library', 'المكتبة', 'الكتب الدينية'],
        [route('days'), 'star', 'الأيام الفاضلة', 'الصيام والسنن حسب التقويم الهجري'],
    ],
    'أدوات' => [
        [route('prayer'), 'compass', 'المواقيت والقبلة', 'كل الأوقات مع الشروق، واتجاه القبلة'],
        [route('tasbih'), 'beads', 'السبحة', 'عدّاد التسبيح'],
        [route('settings').'#widget', 'phone', 'ويدجت الشاشة الرئيسية', 'المواقيت وورد اليوم على شاشة الآيفون'],
        [route('install'), 'download', 'أضيفي التطبيق للشاشة', 'ليفتح كتطبيق عادي'],
        [route('settings'), 'sliders', 'الإعدادات', 'حجم الخط، القارئ، التذكيرات'],
    ],
];
@endphp
<div class="space-y-6 lg:grid lg:grid-cols-2 lg:gap-6 lg:space-y-0">
    @foreach ($groups as $title => $links)
        <section @class(['lg:col-span-2' => $loop->last])>
            <h2 class="mb-2 text-[1.4rem]">{{ $title }}</h2>
            <ul class="card divide-y divide-line overflow-hidden">
                @foreach ($links as [$href, $icon, $label, $sub])
                    <li>
                        <a href="{{ $href }}" class="press flex min-h-16 items-center gap-4 px-4 py-3 hover:bg-surface-2">
                            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-surface-2 text-accent"><x-icon :name="$icon" :size="22" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-[1.1rem] font-semibold">{{ $label }}</span>
                                <span class="block text-[0.95rem] text-muted">{{ $sub }}</span>
                            </span>
                            <x-icon name="forward" :size="18" class="text-muted" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
@if (auth()->user()?->is_admin)
    <p class="mt-6 text-center text-sm text-muted"><a href="{{ route('admin.dashboard') }}" class="underline">لوحة التحكم</a></p>
@endif
@endsection
