<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\PollRun;
use App\Models\WishlistItem;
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

    public function test_first_run_sends_one_summary_then_new_matches_wait_for_the_daily_push(): void
    {
        $this->fakeCraigslist();
        $this->artisan('sparkhouse:poll')->assertSuccessful();

        $this->assertCount(1, $this->pushes());
        $this->assertStringContainsString('Sparkhouse alerts are live', $this->pushes()[0]);
        $this->assertSame(1, PollRun::count());
        // One row per Craigslist post per person, even when a post matches several wishlist items.
        $this->assertSame(Listing::count(), Listing::distinct()->count('external_id'));
        $this->assertTrue(Listing::where('status', 'rejected')->where('title', 'like', '%Barbie%')->exists());
        $this->assertSame(800, Listing::where('external_id', 'cl-7801234567')->value('weight_limit_lbs'));
        // Craigslist's details box: stored, shown, and "new" counts in the score.
        $bunk = Listing::where('external_id', 'cl-7801234567')->first();
        $this->assertSame(['condition' => 'new', 'make / manufacturer' => 'Harriet Bee', 'model name / number' => 'Even Kids Bunk bed'], $bunk->details);
        $this->assertSame(['Condition' => 'New', 'Make' => 'Harriet Bee', 'Model' => 'Even Kids Bunk bed'], $bunk->detailList());
        $this->assertContains('condition: new', $bunk->reasons);

        // Second run: same listings plus one new cubby listing -> exactly one push, not one per matching item.
        $html = str_replace(['7801234569', 'Kids cubby bench w/ hooks'], ['7801234570', 'Solid oak kids cubby bench w/ hooks'], file_get_contents(base_path('tests/fixtures/craigslist-search.html')));
        $this->fakeCraigslist($html);
        $this->artisan('sparkhouse:poll')->assertSuccessful();

        $this->assertCount(1, $this->pushes()); // no push per match anymore

        // 6 PM: one summary of the day's new matches, then nothing again until there's more.
        $this->artisan('sparkhouse:daily')->assertSuccessful();
        $pushes = array_slice($this->pushes(), 1);
        $this->assertSame(['Today: 1 new match to swipe'], $pushes);
        $last = Http::recorded(fn (Request $r) => str_contains($r->url(), 'ntfy.sh'))->last()[0];
        $this->assertStringContainsString('Free Solid oak kids cubby bench', $last->body());
        $this->artisan('sparkhouse:daily')->assertSuccessful();
        $this->assertCount(2, $this->pushes());
    }

    public function test_alerts_say_which_room_and_how_to_use_it(): void
    {
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        $this->fakeCraigslist();
        $this->artisan('sparkhouse:poll')->assertSuccessful();

        $bunk = Listing::where('external_id', 'cl-7801234567')->first();
        $this->assertSame('Bedroom #2', $bunk->suggested_room);
        $this->assertSame('https://images.craigslist.org/00a0a_bunk_600x450.jpg', $bunk->image_url);
        $this->assertStringContainsString('Use it as the full-over-full', $bunk->suggestion);

        $this->fakeCraigslist(str_replace(['7801234569', 'Kids cubby bench w/ hooks'], ['7801234570', 'Solid oak kids cubby bench w/ hooks'], file_get_contents(base_path('tests/fixtures/craigslist-search.html'))));
        $this->artisan('sparkhouse:poll')->assertSuccessful();
        $this->assertStringContainsString('Use it as the cubby bench', (string) Listing::where('external_id', 'cl-7801234570')->orderByDesc('score')->value('suggestion'));
        $this->artisan('sparkhouse:daily')->assertSuccessful();
        $push = Http::recorded(fn (Request $r) => str_contains($r->url(), 'ntfy.sh'))->last()[0];
        $this->assertStringContainsString('for the Laundry', $push->body());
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
        WishlistItem::query()->update(['active' => false]);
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
