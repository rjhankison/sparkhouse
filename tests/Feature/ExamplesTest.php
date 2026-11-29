<?php

namespace Tests\Feature;

use App\Filament\Pages\Swipe;
use App\Filament\Resources\Listings\Pages\ListListings;
use App\Filament\Resources\WishlistItems\Pages\EditWishlistItem;
use App\Filament\Resources\WishlistItems\RelationManagers\ExamplesRelationManager;
use App\Filament\Resources\WishlistItems\WishlistItemResource;
use App\Models\Listing;
use App\Models\User;
use App\Models\WishlistItem;
use App\Services\Examples;
use App\Services\ListingScorer;
use App\Services\Rescorer;
use Database\Seeders\HomePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ExamplesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HomePlanSeeder::class);
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        $this->actingAs(User::factory()->create());
    }

    private function item(string $slug): WishlistItem
    {
        return WishlistItem::where('slug', $slug)->firstOrFail();
    }

    private function listing(string $slug, string $title, array $extra = []): Listing
    {
        static $n = 0;
        $n++;

        return Listing::create($extra + ['wishlist_item_id' => $this->item($slug)->id, 'external_id' => "ex-{$n}", 'url' => "https://madison.craigslist.org/x/{$n}.html",
            'title' => $title, 'status' => 'new', 'score' => 12, 'first_seen_at' => now(), 'last_seen_at' => now()]);
    }

    public function test_store_links_fit_the_item(): void
    {
        $sofa = $this->item('sofa')->retailLinks();
        $this->assertSame(['Pinterest', 'Etsy', 'Wayfair', 'IKEA', 'Ashley', 'Amazon', 'Target', 'Home Depot'], array_keys($sofa));
        $this->assertStringContainsString('industrial%20sectional', $sofa['Amazon']);
        $this->assertSame(['Best Buy', 'Amazon', 'Target'], array_keys($this->item('projector')->retailLinks()));
        $this->get(WishlistItemResource::getUrl('edit', ['record' => $this->item('sofa')]))->assertOk()
            ->assertSee('Shop for ideas')->assertSee('ashleyfurniture.com/search', false);
    }

    public function test_reads_product_pages_and_notices_blocks(): void
    {
        $html = '<html><head><title>x</title><meta property="og:image" content="https://img.test/sofa.jpg">'
            .'<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","name":"Cognac Leather Sofa 84\" W x 38\" D","description":"Top-grain leather on a black metal frame, walnut legs.",'
            .'"offers":{"@type":"Offer","price":"1,299.00"}}</script></head></html>';
        $r = app(Examples::class)->parse($html);
        $this->assertFalse($r['blocked']);
        $this->assertSame('https://img.test/sofa.jpg', $r['image_url']);
        $this->assertSame(1299, $r['price']);
        $this->assertSame(84, $r['width_in']);
        $this->assertSame(38, $r['depth_in']);
        $this->assertTrue(app(Examples::class)->parse('<title>Robot Check</title>')['blocked']);
        $words = Examples::lookWords('Cognac Leather Sofa, black metal frame, walnut legs, IKEA');
        $this->assertContains('leather', $words);
        $this->assertContains('walnut', $words);
        $this->assertNotContains('ikea', $words);
    }

    public function test_examples_lift_lookalike_matches(): void
    {
        $sofa = $this->item('sofa');
        $sofa->examples()->delete(); // start without the design book's looks
        $base = ['title' => 'Sectional', 'price' => 200, 'location' => 'Fitchburg'];
        $body = 'Rust tweed sofa, walnut legs, chenille, 85 x 38';
        $before = (new ListingScorer)->score($base + ['body' => $body], $sofa)['score'];
        // Leather in an example never counts: Rich wants fabric.
        $sofa->examples()->create(['title' => 'Rust tweed sofa', 'words' => ['tweed', 'walnut', 'chenille', 'leather'], 'width_in' => 84]);
        $after = (new ListingScorer)->score($base + ['body' => $body], $sofa->fresh());
        $this->assertSame($before + 4, $after['score']);
        $this->assertContains('like your example: tweed, walnut, chenille', $after['reasons']);
        $this->assertContains("about the size of your example, 7' (84\")", $after['reasons']);
    }

    public function test_use_a_match_as_example_from_swipe_and_matches(): void
    {
        $l = $this->listing('sofa', 'Black steel and cognac leather sectional 84 x 36', ['image_url' => 'https://images.craigslist.org/00a_x_600x450.jpg']);
        Livewire::test(Swipe::class)->assertSee('Use as example for')->call('useAsExample', $l->id)->assertSee('Your example');
        $ex = $this->item('sofa')->examples()->where('source', 'match')->first();
        $this->assertSame($l->id, $ex->listing_id);
        $this->assertSame('GR.1', $ex->code);
        $this->assertSame(84, $ex->width_in);
        $this->assertContains('leather', $ex->words);

        $other = $this->listing('stools', 'Counter stools, black metal');
        Livewire::test(ListListings::class)->callTableAction('example', $other);
        $this->assertSame(1, $this->item('stools')->examples()->where('source', 'match')->count());
    }

    public function test_add_example_from_a_link(): void
    {
        Http::fake([
            'www.wayfair.com/*' => Http::response('<meta property="og:title" content="Industrial Bookcase, black steel and oak, 60&quot; W x 14&quot; D x 54&quot; H"><meta property="og:image" content="https://img.test/shelf.jpg">'),
            'www.amazon.com/*' => Http::response('<title>Robot Check</title>'),
        ]);
        $item = $this->item('coffee-tv');
        Livewire::test(ExamplesRelationManager::class, ['ownerRecord' => $item, 'pageClass' => EditWishlistItem::class])
            ->callTableAction('fromLink', data: ['url' => 'https://www.wayfair.com/p/123', 'notes' => 'open back'])
            ->callTableAction('fromLink', data: ['url' => 'https://www.amazon.com/dp/B0X']);
        $ex = $item->examples()->where('source', 'link')->reorder('id')->get();
        $this->assertSame('Wayfair', $ex[0]->store);
        $this->assertSame([60, 14, 54], [$ex[0]->width_in, $ex[0]->depth_in, $ex[0]->height_in]);
        $this->assertContains('steel', $ex[0]->words);
        $this->assertSame('Amazon product', $ex[1]->title);
    }

    public function test_items_no_longer_searched_leave_the_swipe_queue(): void
    {
        $this->listing('office', 'Big and tall mesh office chair');
        $this->assertSame(1, Swipe::queue()->count());
        $this->item('office')->update(['active' => false]);
        $this->assertSame(0, Swipe::queue()->count());
    }

    public function test_leather_sectionals_score_down(): void
    {
        $sofa = $this->item('sofa');
        $this->assertContains('leather', $sofa->avoid);
        $base = ['title' => 'Sectional sofa', 'price' => 200, 'location' => 'Fitchburg'];
        $fabric = (new ListingScorer)->score($base + ['body' => 'Charcoal fabric sectional, 104 x 38'], $sofa);
        $leather = (new ListingScorer)->score($base + ['body' => 'Cognac leather sectional, 104 x 38'], $sofa);
        $this->assertNotNull($leather['score']); // still shown, just lower
        $this->assertLessThan($fabric['score'] - 3, $leather['score']);
        $this->assertContains('not what you want: leather', $leather['reasons']);
        $this->assertEmpty(array_filter($leather['reasons'], fn ($r) => str_contains($r, 'quality: leather') || str_contains($r, 'style: leather')));

        // A parked leather sofa that no longer passes the search keeps its status but drops to the bottom.
        $parked = $this->listing('sofa', 'Brown Leather Sofa', ['status' => 'later', 'score' => 10, 'decided_at' => now()]);
        app(Rescorer::class)->run();
        $this->assertSame('later', $parked->fresh()->status);
        $this->assertSame(0, $parked->fresh()->score);
        $this->assertStringStartsWith('no longer matches the search', $parked->fresh()->reasons[0]);
    }

    public function test_import_saves_example_images(): void
    {
        Storage::fake('public');
        Http::fake(['i.pinimg.com/*' => Http::response('jpg', 200, ['Content-Type' => 'image/jpeg'])]);
        $this->artisan('sparkhouse:import-design')->expectsOutputToContain('Pinterest picks saved')->assertSuccessful();
        $ex = $this->item('sofa')->examples()->where('source', 'pinterest')->first();
        $this->assertStringContainsString('/storage/picks/', $ex->gallery()[0]);
    }
}
