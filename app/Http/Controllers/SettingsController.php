<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use App\Services\Quran;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $widgetUrl = $user->pref('widget_token') ? route('widget.data', $user->pref('widget_token')) : null;

        return view('settings', [
            'user' => $user,
            'reciters' => Quran::RECITERS,
            'surahReciters' => Quran::SURAH_RECITERS,
            'reciter' => Quran::anyReciter($user->pref('reciter')),
            'vapid' => config('webpush.vapid.public_key'),
            'widgetUrl' => $widgetUrl,
            'widgetScript' => $widgetUrl ? str_replace('__URL__', $widgetUrl, (string) file_get_contents(resource_path('widget/scriptable.js'))) : null,
            'reminders' => [
                'morning' => Setting::get('reminder_morning'),
                'evening' => Setting::get('reminder_evening'),
                'hifz' => Setting::get('reminder_hifz'),
                'daily' => Setting::get('reminder_daily'),
                'sleep' => Setting::get('reminder_sleep'),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'reciter' => 'nullable|in:'.implode(',', array_merge(array_keys(Quran::RECITERS), array_keys(Quran::SURAH_RECITERS))),
            'name' => 'nullable|string|min:2|max:40',
        ]);
        $user = $request->user();

        if (! empty($data['name']) && ! $user->is_admin) {
            $name = User::normaliseName($data['name']);
            $taken = User::query()->where('is_admin', false)->where('name', $name)->whereKeyNot($user->id)->exists();
            if ($taken) {
                return back()->withErrors(['name' => 'هذا الاسم مستخدم، اختاري اسماً آخر.']);
            }
            $user->update(['name' => $name]);
        }

        $prefs = array_filter([
            'reciter' => $data['reciter'] ?? null,
        ], fn ($v) => $v !== null);
        if ($prefs) {
            $user->setPrefs($prefs);
        }

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return back()->with('status', 'تم الحفظ');
    }
}
