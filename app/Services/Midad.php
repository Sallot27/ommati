<?php

namespace App\Services;

use App\Models\AudioItem;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Lectures and Friday khutbas from midad.com.
 * Lists are read from the scholars' lesson pages (and khutba collections) and stored;
 * the mp3 link of a lesson is a pre-signed URL that expires, so it is fetched when played.
 */
class Midad
{
    private const HEADERS = [
        'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1',
        'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        'Accept-Language' => 'ar,en;q=0.8',
    ];

    private function request(string $url)
    {
        return Http::timeout(20)->withHeaders(self::HEADERS)->retry(2, 800, throw: false)->get($url);
    }

    /** What midad.com returns to this server for one list page (for the admin check). */
    public function check(): array
    {
        $url = config('audio.base').'/lessons/scholar/'.config('audio.scholars.ibnbaz.midad').'?page=1';
        try {
            $res = $this->request($url);
        } catch (Throwable $e) {
            return ['url' => $url, 'error' => $e->getMessage()];
        }
        $body = $res->body();
        preg_match('~<title[^>]*>(.*?)</title>~si', $body, $t);
        preg_match_all('~<script[^>]+src="([^"]+)"~i', $body, $scripts);
        preg_match_all('~https?://[^\s"\'<>]*(?:api|graphql|ajax|json)[^\s"\'<>]*~i', $body, $apis);
        $snippets = [];
        $offset = 0;
        while (count($snippets) < 3 && ($pos = mb_stripos($body, 'lesson', $offset)) !== false) {
            $snippets[] = mb_substr($body, max(0, $pos - 120), 280);
            $offset = $pos + 200;
        }

        return [
            'url' => $url,
            'status' => $res->status(),
            'bytes' => strlen($body),
            'title' => trim(html_entity_decode($t[1] ?? '')),
            'lesson_links' => preg_match_all('~/lesson/\d+~', $body),
            'parsed' => count(self::parseList($body)),
            'first' => array_slice(array_column(self::parseList($body), 'title'), 0, 3),
            'scripts' => array_slice(array_unique($scripts[1]), 0, 8),
            'api_urls' => array_slice(array_unique($apis[0]), 0, 8),
            'snippets' => $snippets,
            'head' => mb_substr($body, 0, 600),
        ];
    }

    private function get(string $url): ?string
    {
        try {
            $res = $this->request($url);

            return $res->successful() ? $res->body() : null;
        } catch (Throwable $e) {
            Log::warning('midad: '.$e->getMessage(), ['url' => $url]);

            return null;
        }
    }

    /** All sources to read: [kind, midad id, scholar key|null, url of page N]. */
    public function sources(): array
    {
        $base = config('audio.base');
        $out = [];
        foreach (config('audio.scholars') as $key => $s) {
            $out[] = ['scholar', $s['midad'], $key, fn (int $p) => "{$base}/lessons/scholar/{$s['midad']}?page={$p}"];
        }
        foreach (array_keys(config('audio.khutba_collections')) as $id) {
            $out[] = ['khutbas', $id, null, fn (int $p) => "{$base}/collection/{$id}?page={$p}"];
        }

        return $out;
    }

    /**
     * Read the lesson lists. Incremental by default: a source stops at the first page
     * with nothing new. With $full every page up to max_pages is read.
     *
     * @return array{added: int, updated: int, pages: int, failed: int}
     */
    public function sync(int $maxPages = 0, bool $full = false, ?callable $progress = null): array
    {
        $maxPages = $maxPages ?: (int) config('audio.max_pages');
        $stats = ['added' => 0, 'updated' => 0, 'pages' => 0, 'failed' => 0];
        $scholarIds = collect(config('audio.scholars'))->mapWithKeys(fn ($s, $k) => [$s['midad'] => $k])->all();

        foreach ($this->sources() as [$kind, $id, $scholarKey, $urlFor]) {
            $seen = [];
            for ($page = 1; $page <= $maxPages; $page++) {
                $html = $this->get($urlFor($page));
                $stats['pages']++;
                if ($html === null) {
                    $stats['failed']++;
                    break;
                }
                $items = array_filter(self::parseList($html), fn ($i) => ! isset($seen[$i['id']]));
                if (! $items) {
                    break; // past the last page
                }
                $new = 0;
                foreach ($items as $item) {
                    $seen[$item['id']] = true;
                    // On a scholar's page, skip lessons of other scholars (side lists, "most viewed" boxes).
                    if ($kind === 'scholar' && $item['scholar_ids'] && ! in_array($id, $item['scholar_ids'], true)) {
                        continue;
                    }
                    $key = $scholarKey;
                    foreach ($scholarKey ? [] : $item['scholar_ids'] as $sid) {
                        $key ??= $scholarIds[$sid] ?? null;
                    }
                    // From the khutba collections keep only khutbas; from the scholars everything.
                    [$type, $topic] = self::classify($item['title'], $item['category'] ?? '');
                    if ($kind === 'khutbas') {
                        $type = 'khutba';
                    }
                    $row = AudioItem::query()->firstOrNew(['midad_id' => $item['id']]);
                    $isNew = ! $row->exists;
                    $row->fill([
                        'title' => mb_substr($item['title'], 0, 250),
                        'category' => $item['category'] ? mb_substr($item['category'], 0, 150) : $row->category,
                        'scholar' => $key ?? $row->scholar,
                        'speaker' => $kind === 'scholar' ? config("audio.scholars.$key.name")
                            : ($item['scholar_name'] ? mb_substr($item['scholar_name'], 0, 150) : $row->speaker),
                        'type' => $row->exists && $row->type === 'khutba' ? 'khutba' : $type,
                        'topic' => $topic,
                        'source' => $kind === 'khutbas' ? config("audio.khutba_collections.$id") : null,
                        'published_on' => $item['date'] ?? $row->published_on,
                    ]);
                    if ($row->isDirty()) {
                        $row->save();
                        $isNew ? $stats['added']++ : $stats['updated']++;
                    }
                    $new += $isNew ? 1 : 0;
                }
                $progress && $progress($kind, $id, $page, count($items), $new);
                if (! $full && $new === 0) {
                    break;
                }
                usleep((int) config('audio.delay_ms') * 1000);
            }
        }

        return $stats;
    }

    /** The playable mp3 URL of a lesson (pre-signed, so cached only until shortly before it expires). */
    public function audioUrl(AudioItem $item): ?string
    {
        $key = "midad:mp3:{$item->midad_id}";
        if ($url = Cache::get($key)) {
            return $url;
        }
        $html = $this->get(config('audio.base')."/lesson/{$item->midad_id}");
        $url = $html ? self::parseAudioUrl($html) : null;
        if ($url) {
            Cache::put($key, $url, now()->addSeconds(self::ttl($url)));
        }

        return $url;
    }

    /* ---------------- parsing (pure, unit-tested) ---------------- */

    /**
     * Lesson items on a list page: every link to /lesson/{id} with a title, plus the
     * category, scholar and date found in the same card.
     *
     * @return list<array{id: int, title: string, category: ?string, scholar_id: ?int, scholar_name: ?string, date: ?string}>
     */
    public static function parseList(string $html): array
    {
        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        $xp = new DOMXPath($doc);

        $items = [];
        foreach ($xp->query('//a[contains(@href, "/lesson/")]') as $a) {
            /** @var DOMElement $a */
            if (! preg_match('~/lesson/(\d+)~', $a->getAttribute('href'), $m)) {
                continue;
            }
            $id = (int) $m[1];
            $title = self::clean($a->textContent);
            if ($title === '' || mb_strlen($title) < 2) {
                $title = self::clean($a->getAttribute('title'));
            }
            if ($title === '' || preg_match('/^(استماع|تحميل|المزيد|عرض|مشاهدة)/u', $title)) {
                continue;
            }
            if (isset($items[$id]) && mb_strlen($items[$id]['title']) >= mb_strlen($title)) {
                continue;
            }

            // The card: the nearest ancestor holding only this lesson.
            $card = $a;
            for ($i = 0, $node = $a->parentNode; $i < 6 && $node instanceof DOMElement; $i++, $node = $node->parentNode) {
                $lessons = [];
                foreach ($xp->query('.//a[contains(@href, "/lesson/")]', $node) as $x) {
                    if (preg_match('~/lesson/(\d+)~', $x->getAttribute('href'), $mm)) {
                        $lessons[$mm[1]] = true;
                    }
                }
                if (count($lessons) > 1) {
                    break;
                }
                $card = $node;
            }

            $category = null;
            foreach ($xp->query('.//a[contains(@href, "/category/")]', $card) as $c) {
                $category = self::clean($c->textContent) ?: null;
                break;
            }
            $scholarId = $scholarName = null;
            $scholarIds = [];
            foreach ($xp->query('.//a[contains(@href, "/scholar/")]', $card) as $s) {
                if (preg_match('~/scholar/(\d+)~', $s->getAttribute('href'), $sm)) {
                    $scholarIds[] = (int) $sm[1];
                    if ($scholarId === null) {
                        $scholarId = (int) $sm[1];
                        $scholarName = self::clean($s->textContent) ?: null;
                    }
                }
            }
            $date = null;
            $text = implode(' ', array_map(fn ($n) => $n->nodeValue, iterator_to_array($xp->query('.//text()', $card))));
            if (preg_match('/(?<!\d)(\d{2})-(\d{2})-(\d{4})(?!\d)/', $text, $dm)) {
                $date = "{$dm[3]}-{$dm[2]}-{$dm[1]}";
            }

            $items[$id] = compact('id', 'title', 'category') + ['scholar_id' => $scholarId, 'scholar_name' => $scholarName, 'scholar_ids' => array_values(array_unique($scholarIds)), 'date' => $date];
        }

        return array_values($items);
    }

    /** The mp3 link on a lesson page. */
    public static function parseAudioUrl(string $html): ?string
    {
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5);
        $html = str_replace(['\\/', '\\u0026'], ['/', '&'], $html);
        if (preg_match_all('~https?://[^\s"\'<>()]+?\.mp3(?:\?[^\s"\'<>]*)?~i', $html, $m)) {
            // Prefer the lesson's own file over any other mp3 on the page.
            foreach ($m[0] as $url) {
                if (str_contains($url, '/lessons/')) {
                    return $url;
                }
            }

            return $m[0][0];
        }

        return null;
    }

    /** Seconds the URL can be cached: until an hour before its signature expires. */
    public static function ttl(string $url): int
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        if (isset($q['X-Amz-Date'], $q['X-Amz-Expires'])) {
            $signed = \DateTimeImmutable::createFromFormat('Ymd\THis\Z', $q['X-Amz-Date'], new \DateTimeZone('UTC'));
            if ($signed) {
                $left = $signed->getTimestamp() + (int) $q['X-Amz-Expires'] - time() - 3600;

                return max(60, min($left, 6 * 86400));
            }
        }

        return isset($q['X-Amz-Signature']) || isset($q['Signature']) ? 3600 : 7 * 86400;
    }

    /** [type, topic] from a title and Midad's category label. */
    public static function classify(string $title, string $category = ''): array
    {
        $t = self::normalize($title);
        $c = self::normalize($category);
        $type = preg_match('/(^|\s|:)(ال)?خطب(ه|ة)?(\s|:|$)/u', $t.' ') || str_contains($c, 'خطب') ? 'khutba' : 'lecture';

        $text = " {$t} {$c} ";
        foreach (config('audio.topics') as $key => $topic) {
            foreach ($topic['words'] as $w) {
                if (str_contains($text, $w)) {
                    return [$type, $key];
                }
            }
        }

        return [$type, config('audio.other_topic.key')];
    }

    /** Arabic text without diacritics and with unified letter forms, for keyword matching. */
    public static function normalize(string $s): string
    {
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}\x{0640}]/u', '', $s);
        $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي']);

        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    private static function clean(?string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $s));
    }
}
