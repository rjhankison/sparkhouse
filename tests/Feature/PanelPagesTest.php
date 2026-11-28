<?php

namespace Tests\Feature;

use App\Filament\Resources\Listings\ListingResource;
use App\Filament\Resources\MoveTasks\MoveTaskResource;
use App\Filament\Resources\GroceryItems\GroceryItemResource;
use App\Filament\Resources\Rooms\RoomResource;
use App\Filament\Resources\WishlistItems\WishlistItemResource;
use App\Models\Listing;
use App\Models\Room;
use App\Models\User;
use App\Models\WishlistItem;
use Database\Seeders\HomePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HomePlanSeeder::class);
        $item = WishlistItem::where('slug', 'bunk-bed')->first();
        Listing::create([
            'wishlist_item_id' => $item->id, 'external_id' => 'cl-1', 'url' => 'https://madison.craigslist.org/x/1.html',
            'title' => 'Steel full over full bunk', 'price' => 150, 'location' => 'Fitchburg', 'score' => 11,
            'reasons' => ['states 800 lb limit', 'fits the room'], 'weight_limit_lbs' => 800, 'status' => 'new',
            'first_seen_at' => now(), 'last_seen_at' => now(),
        ]);
        $this->actingAs(User::factory()->create());
    }

    public function test_guests_are_sent_to_login(): void
    {
        auth()->logout();
        $this->get('/')->assertRedirect();
    }

    public function test_every_page_renders(): void
    {
        $this->get('/')->assertOk()->assertSee('Move-in')->assertSee('Steel full over full bunk')->assertSee('manifest.webmanifest', false);
        $this->get(ListingResource::getUrl())->assertOk()->assertSee('Steel full over full bunk')->assertSee('800 lb');
        $this->get(WishlistItemResource::getUrl())->assertOk()->assertSee('Bunk bed that holds an adult on top');
        $this->get(WishlistItemResource::getUrl('edit', ['record' => WishlistItem::first()]))->assertOk()->assertSee('Facebook Marketplace');
        $this->get(WishlistItemResource::getUrl('create'))->assertOk();
        $this->get(RoomResource::getUrl())->assertOk()->assertSee('Great room');
        $this->get(RoomResource::getUrl('edit', ['record' => Room::first()]))->assertOk()->assertSee('Style guide');
        $this->get(MoveTaskResource::getUrl())->assertOk()->assertSee('Lay basement flooring');
        $this->get(GroceryItemResource::getUrl())->assertOk()->assertSee('Frozen pizza');
    }

    public function test_marking_bought_stops_the_search(): void
    {
        $listing = Listing::first();
        \Livewire\Livewire::test(\App\Filament\Resources\Listings\Pages\ListListings::class)
            ->callAction(\Filament\Actions\Testing\TestAction::make('bought')->table($listing))
            ->assertHasNoErrors();
        $this->assertSame('bought', $listing->fresh()->status);
        $this->assertFalse($listing->wishlistItem->fresh()->active);
    }
}
