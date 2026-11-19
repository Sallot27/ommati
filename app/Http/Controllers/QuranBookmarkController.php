<?php

namespace App\Http\Controllers;

use App\Models\QuranBookmark;
use App\Services\Quran;
use Illuminate\Http\Request;

/** "Where we stopped": bookmarks on ayat, per person. */
class QuranBookmarkController extends Controller
{
    public static function payload(QuranBookmark $b, Quran $quran): array
    {
        return [
            'id' => $b->id, 's' => $b->surah, 'a' => $b->ayah, 'note' => $b->note,
            'name' => $quran->surah($b->surah)['name'] ?? '',
            'at' => $b->updated_at?->toIso8601String(),
        ];
    }

    public function store(Request $request, Quran $quran)
    {
        $data = $request->validate([
            'surah' => 'required|integer|min:1|max:114',
            'ayah' => 'required|integer|min:1',
            'note' => 'nullable|string|max:300',
        ]);
        abort_unless($quran->exists($data['surah'], $data['ayah']), 422);

        $b = QuranBookmark::query()->firstOrNew(['user_id' => $request->user()->id, 'surah' => $data['surah'], 'ayah' => $data['ayah']]);
        $b->note = $data['note'] ?? $b->note;
        $b->touch(); // the newest bookmark is "where we stopped"
        $b->save();

        return response()->json(self::payload($b, $quran));
    }

    public function destroy(Request $request, QuranBookmark $bookmark)
    {
        abort_unless($bookmark->user_id === $request->user()->id, 404);
        $bookmark->delete();

        return response()->noContent();
    }
}
