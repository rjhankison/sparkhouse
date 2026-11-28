<?php

namespace Tests\Feature;

use App\Filament\Pages\Style;
use App\Filament\Pages\Swipe;
use App\Models\Listing;
use App\Models\ListingFeedback;
use App\Models\User;
use App\Models\WishlistItem;
use App\Services\ListingScorer;
use App\Services\PreferenceLearner;
use App\Services\RoomFit;
use Database\Seeders\HomePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SwipeAndFitTest extends TestCase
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

        return Listing::create($extra + [
            'wishlist_item_id' => $this->item($slug)->id, 'external_id' => "cl-{$n}", 'url' => "https://madison.craigslist.org/x/{$n}.html",
            'title' => $title, 'body' => 'Solid oak frame from Room & Board. Smoke free, like new.', 'price' => 150, 'location' => 'Madison', 'score' => 9, 'reasons' => [], 'status' => 'new',
            'first_seen_at' => now(), 'last_seen_at' => now(),
        ]);
    }

    public function test_reads_labeled_sizes(): void
    {
        $this->assertSame(['w' => 84, 'd' => 36, 'h' => 33, 'all' => [84, 36, 33]], RoomFit::measure('Sofa 84"W x 36"D x 33"H'));
        $this->assertSame(60, RoomFit::measure('Dresser, 60 inches wide, 18 deep, 34 tall')['w']);
        $this->assertSame(18, RoomFit::measure('Dresser, 60 inches wide, 18 deep, 34 tall')['d']);
        $this->assertSame(['w' => 72, 'd' => 38, 'h' => 30, 'all' => [72, 38, 30]], RoomFit::measure('Table 72 x 38 x 30'));
    }

    public function test_checks_spot_room_and_doors(): void
    {
        $fit = new RoomFit;
        $this->assertSame('fits', $fit->check('Leather sofa 86 x 38 x 32', $this->item('sofa'))['status']);
        $this->assertSame('too_big', $fit->check('Sectional 130" x 100"', $this->item('sofa'))['status']);

        // A 30" deep dresser fits the kids' room but is tight through a 30" bedroom door.
        $this->assertSame('too_big', $fit->check('Dresser 62"W x 40"D x 40"H', $this->item('primary-dresser'))['status']);
        $big = $fit->check('Dresser 44"W x 30"D x 50"H', $this->item('kids-dresser'));
        $this->assertSame('tight', $big['status']);
        $this->assertStringContainsString('bedroom door', implode(' ', $big['notes']));

        // Bunk beds come apart, so doors don't matter.
        $this->assertSame('fits', $fit->check('Bunk bed 80" x 57" x 65"', $this->item('bunk-bed'))['status']);
        $this->assertSame('No size listed', $fit->check('Nice bunk bed', $this->item('bunk-bed'))['label']);
    }

    public function test_swipe_keep_decline_feedback_and_undo(): void
    {
        $a = $this->listing('sofa', 'Glossy white leather sofa');
        $b = $this->listing('sofa', 'Glossy white sectional', ['score' => 8]);
        $c = $this->listing('sofa', 'Cognac leather sofa', ['score' => 7]);

        $page = Livewire::test(Swipe::class)->assertSee('Glossy white leather sofa')->assertSee('3 matches to go');

        $page->call('decline', $a->id)->assertSee("What didn't you like?", false)
            ->call('toggleReason', 'wrong_style')->call('toggleReason', 'too_pricey')
            ->set('note', 'Too shiny')->call('saveFeedback')
            ->assertSee('Cognac leather sofa');
        $this->assertSame('dismissed', $a->fresh()->status);
        $this->assertSame(['wrong_style', 'too_pricey'], ListingFeedback::first()->reasons);

        $page->call('keep', $c->id)->assertSee('Glossy white sectional');
        $this->assertSame('interested', $c->fresh()->status);

        $page->call('decline', $b->id)->call('toggleReason', 'wrong_style')->call('saveFeedback')->assertSee('All caught up');
        $learned = PreferenceLearner::current();
        $this->assertArrayHasKey('glossy', $learned['dislikes']);
        $this->assertSame(135, $learned['price_caps']['sofa']);

        // A new glossy sofa now scores lower, and the Style page shows why.
        $sofa = $this->item('sofa');
        $base = ['title' => 'Sofa', 'price' => 120, 'location' => 'Verona'];
        $plain = (new ListingScorer)->score($base + ['body' => 'Comfy sofa'], $sofa);
        $glossy = (new ListingScorer)->score($base + ['body' => 'Comfy glossy sofa'], $sofa);
        $this->assertLessThan($plain['score'] - 2, $glossy['score']);
        $this->assertTrue(collect($glossy['reasons'])->contains(fn ($r) => str_starts_with($r, 'you usually pass on: ') && str_contains($r, 'glossy')));
        Livewire::test(Style::class)->assertSee('What your swipes taught me')->assertSee('Too shiny')->assertSee('prefers under $135');

        $page->call('undo')->assertSee('Glossy white sectional');
        $this->assertSame('new', $b->fresh()->status);
        $this->assertSame(2, ListingFeedback::count());
    }

    public function test_table_decline_asks_why(): void
    {
        $a = $this->listing('sofa', 'Floral sofa');
        Livewire::test(\App\Filament\Resources\Listings\Pages\ListListings::class)
            ->callTableAction('decline', $a, data: ['reasons' => ['wrong_style'], 'note' => 'Not florals']);
        $this->assertSame('dismissed', $a->fresh()->status);
        $this->assertSame('Not florals', ListingFeedback::first()->note);
    }

    public function test_swipe_page_renders(): void
    {
        $this->listing('bunk-bed', 'Oak bunk', ['fit' => ['status' => 'fits', 'label' => 'Fits Bedroom 2 (kids)', 'notes' => ['Fits the spot.'], 'slot' => null, 'room' => null]]);
        $this->get(Swipe::getUrl())->assertOk()->assertSee('Oak bunk')->assertSee('Fits Bedroom 2 (kids)');
        $this->assertStringContainsString('/swipe', file_get_contents(resource_path('pwa/manifest.webmanifest')));
    }
}
