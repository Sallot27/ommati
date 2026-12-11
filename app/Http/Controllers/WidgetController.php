<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Hijri;
use App\Services\PrayerTimes;
use App\Services\Quran;
use App\Services\Today;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Home-screen widget (iPhone, through the free Scriptable app).
 * A private link per person returns today's prayers and lines as JSON.
 */
class WidgetController extends Controller
{
    /** Create (or replace) the private widget link for the signed-in reader. */
    public function token(Request $request)
    {
        $request->user()->setPrefs(['widget_token' => Str::random(40)]);

        return redirect()->to(route('settings').'#widget')->with('status', 'جهّزنا رابط الويدجت الخاص بك');
    }

    public function data(Request $request, string $token, Today $today, PrayerTimes $prayer)
    {
        abort_unless(strlen($token) === 40, 404);
        $user = User::query()->where('prefs->widget_token', $token)->first() ?? abort(404);

        $lat = (float) $user->pref('location_lat');
        $lng = (float) $user->pref('location_lng');
        $times = $prayer->forDate(now(), $lat, $lng);
        $tomorrow = $times ? $prayer->forDate(now()->addDay(), $lat, $lng) : null;

        $prayers = [];
        $next = null;
        if ($times) {
            $tz = $times['timezone'] ?: config('app.timezone');
            $now = now($tz);
            foreach (PrayerTimes::NAMES as $key => $name) {
                $at = $now->copy()->setTimeFromTimeString($times['timings'][$key]);
                $prayers[] = ['key' => $key, 'name' => $name, 'time' => self::clock($times['timings'][$key]), 'at' => $at->toIso8601String(), 'past' => $at->lte($now)];
                if (! $next && $key !== 'Sunrise' && $at->gt($now)) {
                    $next = ['key' => $key, 'name' => $name, 'time' => self::clock($times['timings'][$key]), 'at' => $at->toIso8601String()];
                }
            }
            if (! $next && $tomorrow) {
                $at = $now->copy()->addDay()->setTimeFromTimeString($tomorrow['timings']['Fajr']);
                $next = ['key' => 'Fajr', 'name' => PrayerTimes::NAMES['Fajr'], 'time' => self::clock($tomorrow['timings']['Fajr']), 'at' => $at->toIso8601String()];
            }
        }

        $lines = array_map(fn ($l) => [
            'key' => $l['key'], 'title' => $l['title'], 'sub' => $l['sub'], 'done' => $l['done'],
            'active' => $l['active'] ?? false, 'url' => $l['href'],
        ], $today->lines($user));

        return response()->json([
            'name' => $user->name,
            'date' => now()->locale('ar')->translatedFormat('l').' '.Hijri::format(now()),
            'place' => $user->pref('location_name') ?: 'مدينتك',
            'next' => $next,
            'prayers' => $prayers,
            'lines' => $lines,
            'reading' => $today->lastPlace($user),
            'app' => url('/'),
            'prayerUrl' => route('prayer'),
        ])->header('Cache-Control', 'private, max-age=300');
    }

    public static function clock(string $hhmm): string
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm));

        return Quran::digits(($h % 12) ?: 12).':'.Quran::digits(str_pad((string) $m, 2, '0', STR_PAD_LEFT)).' '.($h < 12 ? 'ص' : 'م');
    }
}
