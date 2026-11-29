<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Craigslist areas in the US, for a friend to pick where to search. Read from craigslist.org/about/sites
 * once a month; a built-in list of big areas covers the case where that page can't be read.
 */
class CraigslistSites
{
    public const FALLBACK = [
        'albuquerque' => 'New Mexico', 'appleton' => 'Wisconsin', 'atlanta' => 'Georgia', 'austin' => 'Texas', 'baltimore' => 'Maryland',
        'boston' => 'Massachusetts', 'buffalo' => 'New York', 'charlotte' => 'North Carolina', 'chicago' => 'Illinois', 'cincinnati' => 'Ohio',
        'cleveland' => 'Ohio', 'columbus' => 'Ohio', 'dallas' => 'Texas', 'denver' => 'Colorado', 'desmoines' => 'Iowa', 'detroit' => 'Michigan',
        'eauclaire' => 'Wisconsin', 'greenbay' => 'Wisconsin', 'houston' => 'Texas', 'indianapolis' => 'Indiana', 'janesville' => 'Wisconsin',
        'kansascity' => 'Missouri', 'lacrosse' => 'Wisconsin', 'lasvegas' => 'Nevada', 'losangeles' => 'California', 'louisville' => 'Kentucky',
        'madison' => 'Wisconsin', 'memphis' => 'Tennessee', 'miami' => 'Florida', 'milwaukee' => 'Wisconsin', 'minneapolis' => 'Minnesota',
        'nashville' => 'Tennessee', 'neworleans' => 'Louisiana', 'newyork' => 'New York', 'omaha' => 'Nebraska', 'orlando' => 'Florida',
        'philadelphia' => 'Pennsylvania', 'phoenix' => 'Arizona', 'pittsburgh' => 'Pennsylvania', 'portland' => 'Oregon', 'raleigh' => 'North Carolina',
        'richmond' => 'Virginia', 'rockford' => 'Illinois', 'sacramento' => 'California', 'saltlakecity' => 'Utah', 'sanantonio' => 'Texas',
        'sandiego' => 'California', 'seattle' => 'Washington', 'sfbay' => 'California', 'stlouis' => 'Missouri', 'tampa' => 'Florida',
        'washingtondc' => 'District of Columbia', 'wausau' => 'Wisconsin',
    ];

    /** @return array<string, string> site URL => "madison, Wisconsin" */
    public function options(): array
    {
        $list = Cache::get('craigslist-sites');
        if (! $list) {
            try {
                $res = Http::withHeaders(['User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36'])
                    ->timeout(15)->get('https://www.craigslist.org/about/sites');
                $list = $res->successful() ? $this->parse($res->body()) : [];
            } catch (Throwable) {
                $list = [];
            }
            if (count($list) > 50) {
                Cache::put('craigslist-sites', $list, now()->addDays(30));
            }
        }
        if (count($list ?? []) <= 50) {
            $list = collect(self::FALLBACK)->mapWithKeys(fn ($state, $slug) => ["https://{$slug}.craigslist.org" => $slug.', '.$state])->all();
        }
        asort($list, SORT_NATURAL | SORT_FLAG_CASE);

        return $list;
    }

    /** The US section of the sites page: state headings, then links to each area. */
    public function parse(string $html): array
    {
        if (! preg_match('~<h1[^>]*>\s*<a name="US"></a>\s*US\s*</h1>(.*?)(?:<h1|$)~is', $html, $m)) {
            return [];
        }
        $out = [];
        preg_match_all('~<h4>(.*?)</h4>\s*<ul>(.*?)</ul>~is', $m[1], $states, PREG_SET_ORDER);
        foreach ($states as [$all, $state, $links]) {
            preg_match_all('~<a href="(https://[a-z0-9]+\.craigslist\.org)/?"[^>]*>(.*?)</a>~i', $links, $as, PREG_SET_ORDER);
            foreach ($as as [$a, $url, $name]) {
                $out[$url] = trim(html_entity_decode(strip_tags($name))).', '.trim(html_entity_decode(strip_tags($state)));
            }
        }

        return $out;
    }
}
