<?php

namespace App\Services;

use App\Models\ActivityDay;
use App\Models\DailyPick;
use App\Models\Hadith;
use App\Models\User;

/**
 * «صفحة اليوم»: the day's lines of the notebook, shared by the home page and
 * the home-screen widget, so both always say the same thing.
 */
class Today
{
    public function __construct(
        private Daily $daily,
        private Quran $quran,
        private Khatma $khatma,
        private Mushaf $mushaf,
    ) {}

    /** @return list<array{key:string,done:bool,title:string,sub:string,href:string,icon:string,active?:bool}> */
    public function lines(User $user): array
    {
        $today = $user->today();
        $hour = (int) now()->format('G');
        [$s] = $this->daily->ayahRef();

        $pick = DailyPick::query()->find(now()->toDateString());
        $hadith = $pick?->hadith_id ? Hadith::query()->find($pick->hadith_id) : null;

        $goal = $user->hifzGoal();
        $learned = (int) $today->ayahs_memorized;
        $hifzDone = $goal['mode'] === 'count' ? $learned >= $goal['n'] : $learned >= 1;
        $due = $user->memorized()->whereDate('next_review_on', '<=', now()->toDateString())->count();

        $lines = [];
        $lines[] = ['key' => 'morning', 'done' => (bool) $today->morning_done, 'title' => 'أذكار الصباح',
            'sub' => $today->morning_done ? 'تمّت، تقبّل الله منكِ' : ($hour < 12 ? 'الآن، بعد الفجر' : 'وقتها من الفجر إلى الضحى'),
            'href' => route('adhkar.show', 'morning'), 'icon' => 'sun'];

        if ($plan = $this->khatma->plan($user)) {
            $p = $this->khatma->portion($plan);
            $lines[] = ['key' => 'quran', 'done' => (bool) $today->khatma_read, 'title' => 'ورد القرآن',
                'sub' => $today->khatma_read ? 'قرأتِ ورد اليوم' : 'من صفحة '.Quran::digits($p['from']).' إلى '.Quran::digits($p['to']),
                'href' => $today->khatma_read ? route('khatma') : route('khatma.read'), 'icon' => 'book'];
        } else {
            $lines[] = ['key' => 'ayah', 'done' => (bool) $today->ayah_read, 'title' => 'آية اليوم',
                'sub' => 'سورة '.$this->quran->surah($s)['name'].' وتفسيرها',
                'href' => route('ayah.today'), 'icon' => 'book'];
        }

        $lines[] = ['key' => 'hifz', 'done' => $hifzDone, 'title' => 'حفظ اليوم',
            'sub' => match (true) {
                $hifzDone => 'حفظتِ اليوم '.Quran::countAyat($learned).'، بارك الله فيكِ',
                $goal['mode'] === 'count' => 'هدفك '.Quran::countAyat($goal['n']).($learned ? ' · بقي '.Quran::countAyat($goal['n'] - $learned) : ''),
                $goal['mode'] === 'whole' => 'أكملي السورة التي تحفظينها',
                default => 'بدون حد — احفظي ما تيسّر',
            },
            'href' => route('hifz.index'), 'icon' => 'sprout'];

        if ($due > 0) {
            $lines[] = ['key' => 'review', 'done' => false, 'title' => 'المراجعة',
                'sub' => Quran::countAyat($due).' حان موعد مراجعتها', 'href' => route('hifz.review'), 'icon' => 'repeat'];
        }

        $lines[] = ['key' => 'evening', 'done' => (bool) $today->evening_done, 'title' => 'أذكار المساء',
            'sub' => $today->evening_done ? 'تمّت، تقبّل الله منكِ' : ($hour >= 15 ? 'الآن، بعد العصر' : 'بعد العصر'),
            'href' => route('adhkar.show', 'evening'), 'icon' => 'moon'];

        $lines[] = ['key' => 'hadith', 'done' => (bool) $today->hadith_read, 'title' => 'حديث اليوم',
            'sub' => $hadith?->title ?? 'الحديث وشرحه وفوائده', 'href' => route('hadith.today'), 'icon' => 'quote'];

        // The line to do now: the adhkar of this time of day if not done yet, otherwise the first line not done
        // (the morning and evening adhkar only count in their own time).
        $timely = $hour >= 15 ? 'evening' : ($hour >= 4 && $hour < 12 ? 'morning' : null);
        foreach ($lines as $i => $l) {
            if ($l['key'] === $timely && ! $l['done']) {
                $lines[$i]['active'] = true;

                return $lines;
            }
        }
        foreach ($lines as $i => $l) {
            if ($l['done'] || ($l['key'] === 'evening' && $hour < 15) || ($l['key'] === 'morning' && $hour >= 15)) {
                continue;
            }
            $lines[$i]['active'] = true;
            break;
        }

        return $lines;
    }

    /** Last seven days, oldest first: whether anything was done that day. */
    public function week(User $user): array
    {
        $from = now()->startOfDay()->subDays(6);
        $days = ActivityDay::query()->where('user_id', $user->id)->whereDate('date', '>=', $from->toDateString())->get()
            ->keyBy(fn ($d) => substr((string) $d->date, 0, 10));

        return collect(range(0, 6))->map(function ($i) use ($from, $days) {
            $date = $from->copy()->addDays($i);
            $d = $days[$date->toDateString()] ?? null;
            $on = $d && ($d->ayahs_memorized > 0 || $d->ayahs_reviewed > 0 || $d->adhkar_sessions > 0
                || $d->morning_done || $d->evening_done || $d->ayah_read || $d->hadith_read || $d->khatma_read);

            return ['on' => (bool) $on, 'today' => $i === 6, 'label' => $date->locale('ar')->translatedFormat('l')];
        })->all();
    }

    /** Where she stopped reading: the newer of the mushaf page and the surah reader. */
    public function lastPlace(User $user): ?array
    {
        $p = $user->pref('last_place');
        if (! is_array($p)) {
            if ($page = (int) $user->pref('mushaf_page')) {
                $p = ['mode' => 'mushaf', 'page' => $page];
            } elseif (is_array($lr = $user->pref('last_read'))) {
                $p = ['mode' => 'surah', 's' => (int) $lr['s'], 'a' => (int) $lr['a']];
            } else {
                return null;
            }
        }

        if ($p['mode'] === 'mushaf') {
            $page = (int) $p['page'];
            $meta = $this->mushaf->pages()[$page - 1] ?? null;
            $sn = $meta['s'][0] ?? null;

            return ['mode' => 'mushaf', 'page' => $page, 'href' => route('mushaf', $page),
                'title' => $sn ? 'سورة '.$this->quran->surah($sn)['name'] : 'المصحف',
                'sub' => 'صفحات المصحف · صفحة '.Quran::digits($page)];
        }

        $s = (int) $p['s'];
        $a = (int) $p['a'];
        if (! $this->quran->exists($s, $a)) {
            return null;
        }

        return ['mode' => 'surah', 's' => $s, 'a' => $a, 'href' => route('quran.show', $s).'?a='.$a,
            'title' => 'سورة '.$this->quran->surah($s)['name'].' — الآية '.Quran::digits($a),
            'sub' => 'السورة كاملة'];
    }
}
