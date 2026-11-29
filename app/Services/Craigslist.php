<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class CraigslistBlocked extends RuntimeException {}

/**
 * Reads Craigslist's no-JavaScript search results page. Craigslist has no public API,
 * but serves plain HTML results to simple clients; we keep requests slow and few.
 */
class Craigslist
{
    private const UA = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36';

    /** @param  array{site:string, postal:string, radius_miles:int}|null  $area  a friend's area; Rich's by default */
    public function searchUrl(string $category, string $query, ?int $maxPrice = null, ?array $area = null): string
    {
        $cfg = array_merge(config('sparkhouse.craigslist'), array_filter($area ?? []));
        $params = [
            'query' => $query,
            'postal' => $cfg['postal'],
            'search_distance' => $cfg['radius_miles'],
            'bundleDuplicates' => 1,
        ];
        if ($maxPrice && $category !== 'zip') {
            $params['max_price'] = $maxPrice;
        }

        return rtrim($cfg['site'], '/')."/search/{$category}?".http_build_query($params);
    }

    /** @return array<int, array{external_id:string,url:string,title:string,price:?int,location:string}> */
    public function search(string $category, string $query, ?int $maxPrice = null, ?array $area = null): array
    {
        return $this->parseResults($this->get($this->searchUrl($category, $query, $maxPrice, $area)));
    }

    /** @return array{body:string, image:?string} description text and main photo of a posting */
    public function fetchPosting(string $url): array
    {
        $page = $this->get($url);

        $images = $this->parseImages($page);

        return ['body' => $this->parseBody($page), 'image' => $this->parseImage($page) ?? ($images[0] ?? null), 'images' => $images, 'details' => $this->parseDetails($page)];
    }

    /**
     * The details box on a posting, e.g. ['condition' => 'new', 'make / manufacturer' => 'Harriet Bee',
     * 'model name / number' => 'Even Kids Bunk bed']. Handles the current layout (labl/valu spans) and
     * the older one ("condition: <b>new</b>").
     *
     * @return array<string, string>
     */
    public function parseDetails(string $page): array
    {
        $out = [];
        // Current layout: <div class="attr"><span class="labl">condition:</span><span class="valu">new</span></div>
        if (preg_match_all('~<span[^>]*class="[^"]*\blabl\b[^"]*"[^>]*>(.*?)</span>\s*<span[^>]*class="[^"]*\bvalu\b[^"]*"[^>]*>(.*?)</span>~s', $page, $m, PREG_SET_ORDER)) {
            foreach ($m as [, $k, $v]) {
                $out[rtrim(mb_strtolower($this->clean($k)), ': ')] = $this->clean($v);
            }
        }
        // Older layout: <p class="attrgroup"><span>condition: <b>new</b></span></p>
        if (! $out && preg_match_all('~<p[^>]*class="[^"]*\battrgroup\b[^"]*"[^>]*>(.*?)</p>~s', $page, $groups)) {
            preg_match_all('~<span[^>]*>\s*([^<:]{2,40}):\s*<b>(.*?)</b>\s*</span>~s', implode("\n", $groups[1]), $m, PREG_SET_ORDER);
            foreach ($m as [, $k, $v]) {
                $out[mb_strtolower($this->clean($k))] = $this->clean($v);
            }
        }

        return array_slice(array_filter($out, fn ($v, $k) => $k !== '' && $v !== '' && mb_strlen($v) <= 120, ARRAY_FILTER_USE_BOTH), 0, 20, true);
    }

    /**
     * Every photo in a posting, in order, at the 600x450 size. Craigslist lists each picture
     * several times (gallery, thumbnails, imgList JSON) at different sizes; the id dedupes them.
     *
     * @return array<string>
     */
    public function parseImages(string $page): array
    {
        $page = str_replace('\\/', '/', $page);
        preg_match_all('~https://images\.craigslist\.org/([A-Za-z0-9]+_[A-Za-z0-9]+(?:_[A-Za-z0-9]+)??)_(?:\d+x\d+c?)\.(?:jpe?g|png|webp)~i', $page, $m);
        $ids = array_values(array_unique($m[1]));

        return array_map(fn ($id) => "https://images.craigslist.org/{$id}_600x450.jpg", array_slice($ids, 0, 24));
    }

    public function parseBody(string $page): string
    {
        if (! preg_match('~<section id="postingbody">(.*?)</section>~s', $page, $m)) {
            return '';
        }

        return trim(str_replace('QR Code Link to This Post', '', $this->clean($m[1])));
    }

    /** The listing's first photo: og:image, else the first images.craigslist.org picture. */
    public function parseImage(string $page): ?string
    {
        if (preg_match('~<meta\s+property="og:image"\s+content="([^"]+)"~i', $page, $m)
            || preg_match('~<meta\s+content="([^"]+)"\s+property="og:image"~i', $page, $m)
            || preg_match('~(https://images\.craigslist\.org/[^"\'\s]+?\.(?:jpe?g|png|webp))~i', $page, $m)) {
            $url = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);

            return str_starts_with($url, 'https://') ? $url : null;
        }

        return null;
    }

    public function parseResults(string $page): array
    {
        preg_match_all('~<li class="cl-static-search-result"[^>]*>(.*?)</li>~s', $page, $blocks);
        $out = [];
        foreach ($blocks[1] as $b) {
            if (! preg_match('~<a href="([^"]+)"~', $b, $href) || ! preg_match('~<div class="title">(.*?)</div>~s', $b, $title)) {
                continue;
            }
            $url = html_entity_decode($href[1], ENT_QUOTES | ENT_HTML5);
            $price = null;
            if (preg_match('~<div class="price">(.*?)</div>~s', $b, $p) && preg_match('~([\d,]+)~', $this->clean($p[1]), $n)) {
                $price = (int) str_replace(',', '', $n[1]);
            }
            $location = preg_match('~<div class="location">(.*?)</div>~s', $b, $l) ? $this->clean($l[1]) : '';
            $id = preg_match('~/(\d{8,})\.html~', $url, $pid) ? $pid[1] : md5($url);
            $out[] = [
                'external_id' => 'cl-'.$id,
                'url' => $url,
                'title' => $this->clean($title[1]),
                'price' => $price,
                'location' => $location,
            ];
        }

        return $out;
    }

    private function get(string $url): string
    {
        $res = Http::withHeaders([
            'User-Agent' => self::UA,
            'Accept' => 'text/html,application/xhtml+xml',
            'Accept-Language' => 'en-US,en;q=0.9',
        ])->timeout(25)->get($url);

        if (in_array($res->status(), [403, 429, 503], true)) {
            throw new CraigslistBlocked('HTTP '.$res->status().' from '.parse_url($url, PHP_URL_HOST));
        }
        $res->throw();

        return $res->body();
    }

    private function clean(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5)));
    }
}
