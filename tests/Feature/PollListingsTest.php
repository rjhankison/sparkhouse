<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\PollRun;
use Database\Seeders\HomePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PollListingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HomePlanSeeder::class);
        config(['sparkhouse.craigslist.delay_seconds' => 0, 'sparkhouse.ntfy.topic' => 'test-topic']);
    }

    private string $searchHtml = '';

    private function fakeCraigslist(?string $search = null): void
    {
        $this->searchHtml = $search ?? file_get_contents(base_path('tests/fixtures/craigslist-search.html'));
        if ($search !== null) {
            return; // fake already registered; the closure reads the new page
        }
        Http::fake([
            'madison.craigslist.org/search/*' => fn () => Http::response($this->searchHtml),
            // Only the bunk bed listing has the 800 lb description; others have a plain one.
            'madison.craigslist.org/fuo/*' => fn (Request $r) => Http::response(str_contains($r->url(), 'bunk') || str_contains($r->url(), 'heavy-duty')
                ? file_get_contents(base_path('tests/fixtures/craigslist-posting.html'))
                : '<section id="postingbody">Nice condition, smoke free home.</section>'),
            'ntfy.sh/*' => Http::response('{}'),
        ]);
    }

    private function pushes(): array
    {
        return Http::recorded(fn (Request $r) => str_contains($r->url(), 'ntfy.sh'))->map(fn ($p) => $p[0]->header('Title')[0])->values()->all();
    }

    public function test_first_run_sends_one_summary_then_one_push_per_new_listing(): void
    {
        $this->fakeCraigslist();
        $this->artisan('sparkhouse:poll')->assertSuccessful();

        $this->assertCount(1, $this->pushes());
        $this->assertStringContainsString('Sparkhouse alerts are live', $this->pushes()[0]);
        $this->assertSame(1, PollRun::count());
        $this->assertTrue(Listing::where('status', 'rejected')->where('title', 'like', '%Barbie%')->exists());
        $this->assertSame(800, Listing::where('external_id', 'cl-7801234567')->value('weight_limit_lbs'));

        // Second run: same listings plus one new cubby listing -> exactly one push, not one per matching item.
        $html = str_replace(['7801234569', 'Kids cubby bench w/ hooks'], ['7801234570', 'Solid oak kids cubby bench w/ hooks'], file_get_contents(base_path('tests/fixtures/craigslist-search.html')));
        $this->fakeCraigslist($html);
        $this->artisan('sparkhouse:poll')->assertSuccessful();

        $pushes = array_slice($this->pushes(), 1);
        $this->assertCount(1, $pushes);
        $this->assertStringContainsString('Free Solid oak kids cubby bench', $pushes[0]);
    }

    public function test_alerts_say_which_room_and_how_to_use_it(): void
    {
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        $this->fakeCraigslist();
        $this->artisan('sparkhouse:poll')->assertSuccessful();

        $bunk = Listing::where('external_id', 'cl-7801234567')->first();
        $this->assertSame('Bedroom 2 (kids)', $bunk->suggested_room);
        $this->assertSame('https://images.craigslist.org/00a0a_bunk_600x450.jpg', $bunk->image_url);
        $this->assertStringContainsString('Use it as the full-over-full bunk', $bunk->suggestion);

        $this->fakeCraigslist(str_replace(['7801234569', 'Kids cubby bench w/ hooks'], ['7801234570', 'Solid oak kids cubby bench w/ hooks'], file_get_contents(base_path('tests/fixtures/craigslist-search.html'))));
        $this->artisan('sparkhouse:poll')->assertSuccessful();
        $push = Http::recorded(fn (Request $r) => str_contains($r->url(), 'ntfy.sh'))->last()[0];
        $this->assertStringContainsString('For the Entry drop zone: Use it as the cubby bench', $push->body());
    }

    public function test_reposts_do_not_alert_twice(): void
    {
        $this->fakeCraigslist();
        $this->artisan('sparkhouse:poll')->assertSuccessful();
        $this->fakeCraigslist(str_replace('7801234569', '7801234570', file_get_contents(base_path('tests/fixtures/craigslist-search.html'))));
        $this->artisan('sparkhouse:poll')->assertSuccessful();
        $this->assertCount(1, $this->pushes()); // just the first-run summary
        $this->assertSame('rejected', Listing::where('external_id', 'cl-7801234570')->value('status'));
    }

    public function test_bought_items_are_not_searched(): void
    {
        $this->fakeCraigslist();
        \App\Models\WishlistItem::query()->update(['active' => false]);
        $this->artisan('sparkhouse:poll')->assertSuccessful();
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'craigslist'));
    }

    public function test_dry_run_saves_nothing(): void
    {
        $this->fakeCraigslist();
        $this->artisan('sparkhouse:poll --dry')->assertSuccessful();
        $this->assertSame(0, Listing::count());
        $this->assertSame([], $this->pushes());
    }
}
