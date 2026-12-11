<?php

namespace App\Http\Controllers;

use App\Services\Quran;
use App\Services\Tafsir;
use Illuminate\Http\Request;

class QuranController extends Controller
{
    public function index(Request $request, Quran $quran)
    {
        $lastRead = $request->user()->pref('last_read');

        return view('quran.index', [
            'surahs' => $quran->index(),
            'mushafPage' => $request->user()->pref('mushaf_page'),
            'bookmarks' => $request->user()->quranBookmarks()->limit(30)->get()
                ->map(fn ($b) => QuranBookmarkController::payload($b, $quran))->values(),
            'lastRead' => is_array($lastRead) && $quran->exists((int) $lastRead['s'], (int) $lastRead['a'])
                ? $lastRead + ['name' => $quran->surah((int) $lastRead['s'])['name']] : null,
        ]);
    }

    public function show(Request $request, Quran $quran, int $surah)
    {
        $s = $quran->surah($surah) ?? abort(404);

        return view('quran.show', [
            'surah' => $s,
            'prev' => $quran->surah($surah - 1),
            'next' => $quran->surah($surah + 1),
            'reciters' => Quran::RECITERS,
            'surahReciters' => Quran::SURAH_RECITERS,
            'reciter' => Quran::anyReciter($request->user()->pref('reciter')),
            'bookmarks' => $request->user()->quranBookmarks()->where('surah', $surah)->get()
                ->map(fn ($b) => QuranBookmarkController::payload($b, $quran))->values(),
        ]);
    }

    /** Ayah texts and audio URLs for the player and the memorization screen. */
    public function data(Request $request, Quran $quran, int $surah)
    {
        $s = $quran->surah($surah) ?? abort(404);
        $requested = Quran::anyReciter($request->query('reciter', $request->user()->pref('reciter')));
        $reciter = Quran::reciter($requested); // per-ayah files (al-Husary if a whole-surah reciter is chosen)

        return response()->json([
            'n' => $s['n'],
            'name' => $s['name'],
            'count' => $s['count'],
            'reciter' => $reciter,
            'full' => Quran::surahAudioUrl($requested, $surah),
            'ayahs' => collect($s['ayahs'])->map(fn ($text, $i) => [
                'n' => $i + 1,
                'text' => $text,
                'page' => $s['pages'][$i],
                'audio' => $quran->audioUrl($reciter, $surah, $i + 1),
            ])->all(),
        ])->header('Cache-Control', 'public, max-age=86400');
    }

    public function tafsir(Request $request, Quran $quran, Tafsir $tafsir, int $surah, int $ayah)
    {
        abort_unless($quran->exists($surah, $ayah), 404);
        $source = $request->query('source', 'muyassar');
        abort_unless(isset(Tafsir::SOURCES[$source]), 404);

        $text = $tafsir->text($source, $surah, $ayah);
        // The first ayah of a surah carries an introduction to the surah before "[التفسير]":
        // show the ayah's tafsir first and the introduction after it.
        if ($text !== null && str_contains($text, '[التفسير]')) {
            [$intro, $body] = array_map('trim', explode('[التفسير]', $text, 2));
            $text = $body.($intro !== '' ? "\n\n— عن السورة —\n\n".$intro : '');
        }

        return response()->json([
            'source' => Tafsir::SOURCES[$source],
            'text' => $text,
        ]);
    }

    public function lastRead(Request $request, Quran $quran)
    {
        $data = $request->validate(['s' => 'required|integer', 'a' => 'required|integer']);
        abort_unless($quran->exists($data['s'], $data['a']), 422);
        $request->user()->setPrefs(['last_read' => ['s' => $data['s'], 'a' => $data['a']], 'last_place' => ['mode' => 'surah', 's' => $data['s'], 'a' => $data['a'], 'at' => now()->timestamp]]);

        return response()->noContent();
    }

    public function listen(Request $request, Quran $quran)
    {
        return view('quran.listen', [
            'surahs' => $quran->index(),
            'reciters' => Quran::RECITERS,
            'surahReciters' => array_map(fn ($r, $id) => $r + ['available' => Quran::surahsFor($id)], Quran::SURAH_RECITERS, array_keys(Quran::SURAH_RECITERS)),
            'surahReciterIds' => array_keys(Quran::SURAH_RECITERS),
            'reciter' => Quran::anyReciter($request->user()->pref('reciter')),
        ]);
    }
}
