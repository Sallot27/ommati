<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Services\Daily;
use App\Services\Hijri;
use App\Services\Occasions;
use App\Services\Quran;
use App\Services\Today;
use App\Services\Treasury;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request, Daily $daily, Quran $quran, Occasions $occasions, Treasury $treasury, Today $todayPage)
    {
        $user = $request->user();
        $hour = (int) now()->format('G');
        $greeting = match (true) {
            $hour < 4 => 'طابت ليلتك',
            $hour < 12 => 'صباح الخير',
            $hour < 17 => 'نهارك سعيد',
            default => 'مساء الخير',
        };

        [$s, $from, $to] = $daily->ayahRef();

        return view('home', [
            'user' => $user,
            'greeting' => $greeting,
            'lines' => $todayPage->lines($user),
            'week' => $todayPage->week($user),
            'place' => $todayPage->lastPlace($user),
            'ayah' => ['surah' => $quran->surah($s)['name'], 's' => $s, 'from' => $from, 'to' => $to, 'text' => $quran->ayah($s, $from)],
            'message' => Message::query()->where('is_active', true)->latest()->first(),
            'occasions' => $occasions->on(now()),
            'hijri' => Hijri::format(now()),
            // One rotating card instead of several: the Name of the day on odd days, a saying of the imams on even days.
            'nameOfDay' => now()->dayOfYear % 2 ? $treasury->nameOfDay() : null,
            'quote' => now()->dayOfYear % 2 ? null : $treasury->quoteOfDay(),
            'quoteImams' => $treasury->quotesData()['imams'],
            'memorized' => $user->memorized()->count(),
            'due' => $user->memorized()->whereDate('next_review_on', '<=', now()->toDateString())->count(),
            'bookmarks' => $user->quranBookmarks()->count(),
            'mushafPage' => (int) $user->pref('mushaf_page'),
            'hasKhatma' => (bool) app(\App\Services\Khatma::class)->plan($user),
        ]);
    }
}
