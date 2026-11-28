<?php

namespace Tests\Feature;

use App\Filament\Pages\Swipe;
use App\Filament\Resources\Listings\Pages\ListListings;
use App\Models\Listing;
use App\Models\User;
use App\Models\WishlistItem;
use App\Services\Rescorer;
use Database\Seeders\HomePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AddByLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HomePlanSeeder::class);
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        $this->actingAs(User::factory()->create());
    }

    public function test_marketplace_listing_typed_in_gets_scored_and_fit_checked(): void
    {
        Http::fake(['*' => Http::response('<title>Log in</title>', 200)]);
        Livewire::test(Swipe::class)->callAction('addByLink', data: [
            'url' => 'https://www.facebook.com/marketplace/item/123456/',
            'title' => 'Solid oak bunk bed, full over full',
            'price' => 250, 'location' => 'Verona',
            'details' => 'Amish built, 80" x 57" x 66" tall, holds 400 lb per bunk',
        ])->assertHasNoActionErrors()->assertSee('Solid oak bunk bed');

        $l = Listing::where('source', 'facebook')->firstOrFail();
        $this->assertSame('bunk-bed', $l->wishlistItem->slug);
        $this->assertSame('Bedroom #2', $l->suggested_room);
        $this->assertNotNull($l->fit);
        $this->assertSame(400, $l->weight_limit_lbs);
        Http::assertNothingSent(); // Facebook pages aren't read.

        // Rescoring never filters out something he added himself.
        $l->update(['title' => 'Something', 'body' => '', 'score' => 5]);
        app(Rescorer::class)->run();
        $this->assertSame('new', $l->fresh()->status);
    }

    public function test_reads_open_pages_and_asks_for_a_title_when_it_cannot(): void
    {
        Http::fake(['www.estatesales.net/*' => Http::response('<meta property="og:title" content="Black metal counter stools, set of 3, 25 in seat"><meta property="og:image" content="https://img.test/s.jpg">')]);
        $stools = WishlistItem::where('slug', 'stools')->first();
        Livewire::test(ListListings::class)->callAction('addByLink', data: ['url' => 'https://www.estatesales.net/WI/Madison/1', 'wishlist_item_id' => $stools->id])
            ->assertHasNoActionErrors();
        $l = Listing::where('source', 'estatesales')->firstOrFail();
        $this->assertSame('https://img.test/s.jpg', $l->image_url);
        $this->assertSame('Black metal counter stools, set of 3, 25 in seat', $l->title);

        Livewire::test(ListListings::class)->callAction('addByLink', data: ['url' => 'https://offerup.com/item/detail/9']);
        $this->assertSame(0, Listing::where('source', 'offerup')->count());
    }
}
