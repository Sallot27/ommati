<?php

namespace App\Http\Controllers;

use App\Models\AudioItem;
use App\Services\Midad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AudioController extends Controller
{
    public function index(Request $request)
    {
        $types = config('audio.types');
        $type = array_key_exists($request->query('type'), $types) ? $request->query('type') : 'lecture';
        $topics = collect(config('audio.topics'))->map(fn ($t) => $t['name'])
            ->put(config('audio.other_topic.key'), config('audio.other_topic.name'));
        $topic = $topics->has($request->query('topic')) ? $request->query('topic') : null;
        $scholars = collect(config('audio.scholars'));
        $scholar = $scholars->has($request->query('scholar')) ? $request->query('scholar') : null;
        $q = trim((string) $request->query('q'));

        $base = AudioItem::query()->where('type', $type)
            ->when($type === 'lecture', fn ($w) => $w->whereIn('scholar', $scholars->keys()));
        $counts = (clone $base)->when($scholar, fn ($w) => $w->where('scholar', $scholar))
            ->selectRaw('topic, count(*) as n')->groupBy('topic')->pluck('n', 'topic');

        $items = (clone $base)
            ->when($topic, fn ($w) => $w->where('topic', $topic))
            ->when($scholar, fn ($w) => $w->where('scholar', $scholar))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('title', 'like', "%{$q}%")->orWhere('category', 'like', "%{$q}%")))
            ->orderByDesc('published_on')->orderByDesc('id')
            ->paginate(30)->withQueryString();

        // Nothing listed yet (first deploy, or the deploy-time read failed): read the first
        // pages after this response, at most once every 10 minutes.
        $empty = ! AudioItem::query()->exists();
        if ($empty && Cache::add('audio:first-sync', true, now()->addMinutes(10))) {
            dispatch(function () {
                @set_time_limit(300);
                app(Midad::class)->sync(maxPages: 3, full: true);
            })->afterResponse();
        }

        $last = $request->user()->pref('audio_last');
        $lastItem = is_array($last) ? AudioItem::find($last['id'] ?? 0) : null;

        return view('audio.index', [
            'types' => $types, 'type' => $type,
            'topics' => $topics, 'topic' => $topic, 'counts' => $counts,
            'scholars' => $scholars, 'scholar' => $scholar,
            'q' => $q, 'items' => $items,
            'lastItem' => $lastItem, 'lastPos' => (int) ($last['t'] ?? 0),
            'empty' => $empty,
        ]);
    }

    /** The current mp3 link of an item (Midad's links are signed and expire). */
    public function source(AudioItem $item, Midad $midad)
    {
        $url = $midad->audioUrl($item);

        return $url
            ? response()->json(['url' => $url])
            : response()->json(['error' => 'unavailable', 'page' => $item->pageUrl()], 502);
    }

    public function progress(Request $request, AudioItem $item)
    {
        $data = $request->validate(['t' => 'required|integer|min:0|max:86400']);
        $request->user()->setPrefs(['audio_last' => ['id' => $item->id, 't' => $data['t']]]);

        return response()->noContent();
    }
}
