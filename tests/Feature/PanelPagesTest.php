<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\House;
use App\Filament\Pages\Style;
use App\Filament\Resources\GroceryItems\GroceryItemResource;
use App\Filament\Resources\Listings\ListingResource;
use App\Filament\Resources\Listings\Pages\ListListings;
use App\Filament\Resources\MoveTasks\MoveTaskResource;
use App\Filament\Resources\Rooms\RoomResource;
use App\Filament\Resources\WishlistItems\WishlistItemResource;
use App\Models\Inspiration;
use App\Models\Listing;
use App\Models\Room;
use App\Models\Setting;
use App\Models\User;
use App\Models\WishlistItem;
use Database\Seeders\HomePlanSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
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
        $this->get(RoomResource::getUrl())->assertOk()->assertSee('Great Room');
        $this->get(RoomResource::getUrl('edit', ['record' => Room::first()]))->assertOk()->assertSee('Style guide');
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        $great = Room::where('name', 'Great Room')->first();
        $this->assertNotEmpty($great->layouts);
        $this->assertContains('style/great-room.png', $great->style_images);
        $this->get(RoomResource::getUrl('view', ['record' => $great]))->assertOk()
            ->assertSee('storage/style/great-room.png', false)
            ->assertSee('Warm Industrial')
            ->assertSee('What to look for');
        $this->get(MoveTaskResource::getUrl())->assertOk()->assertSee('Lay basement flooring');
        $this->get(GroceryItemResource::getUrl())->assertOk()->assertSee('Frozen pizza');
    }

    public function test_search_one_item_from_the_dashboard(): void
    {
        config(['sparkhouse.craigslist.delay_seconds' => 0]);
        Http::fake([
            'madison.craigslist.org/search/*' => Http::response(file_get_contents(base_path('tests/fixtures/craigslist-search.html'))),
            'madison.craigslist.org/*' => Http::response(file_get_contents(base_path('tests/fixtures/craigslist-posting.html'))),
            '*' => Http::response('{}'),
        ]);
        $cubbies = WishlistItem::where('slug', 'cubbies')->first();
        Livewire::test(Dashboard::class)
            ->callAction('searchOne', data: ['item' => $cubbies->id])
            ->assertHasNoActionErrors();
        Http::assertSent(fn ($r) => str_contains($r->url(), 'query=cubby'));
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'query=bunk'));
        $this->assertTrue(Listing::where('wishlist_item_id', $cubbies->id)->exists());
    }

    public function test_house_photos_are_saved_and_shown(): void
    {
        Storage::fake('public');
        Http::fake([
            'ssl.cdn-redfin.com/*' => Http::response('JPEGDATA'),
            'veridianhomes.com/*' => Http::response('%PDF-1.4'),
        ]);
        $this->artisan('sparkhouse:fetch-house-photos')->assertSuccessful();

        Storage::disk('public')->assertExists(['house/0.jpg', 'house/11.jpg', 'house/floor-plan.pdf']);
        $basement = Room::where('name', 'Basement')->first();
        $this->assertSame('house/11.jpg', $basement->photos[0]['path']);
        $this->assertTrue(Room::where('name', 'Bedroom #2')->first()->photos[0]['unconfirmed']);

        $this->get(House::getUrl())->assertOk()->assertSee('house/0.jpg')->assertSee('floor-plan.pdf');
        $this->get(RoomResource::getUrl('view', ['record' => $basement]))->assertOk()->assertSee('house/11.jpg')->assertSee('framed office section');

        // Second run doesn't download again.
        $this->artisan('sparkhouse:fetch-house-photos')->expectsOutputToContain('Downloaded 0')->assertSuccessful();
    }

    public function test_style_page_shows_the_look_and_can_be_confirmed(): void
    {
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        $this->get(Style::getUrl())->assertOk()
            ->assertSee('Palette')->assertSee('matte black')->assertSee('pinterest.com/pin/497858933811848824', false);
        Livewire::test(Style::class)->callAction('confirm');
        $this->assertTrue(Style::confirmedCurrent());
        Livewire::test(Style::class)->callAction('suggest', data: ['note' => 'More black metal']);
        $this->assertSame('More black metal', Setting::get('style_feedback')[0]['note']);
    }

    public function test_style_inspiration_gallery(): void
    {
        Storage::fake('public');
        Http::fake(['i.pinimg.com/*' => Http::response('IMG')]);
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        $this->artisan('sparkhouse:import-inspiration', ['--dir' => base_path('tests/fixtures/style')])->assertSuccessful();
        $this->assertSame(2, Inspiration::whereNotNull('path')->count());
        $this->get(Style::getUrl())->assertOk()
            ->assertSeeInOrder(['Inspiration', 'Whole house', 'Moody greige', 'Great Room', 'Black steel and cognac'])
            ->assertSee('https://www.pinterest.com/pin/1/', false);
    }

    public function test_one_click_decline(): void
    {
        $listing = Listing::first();
        Livewire::test(ListListings::class)
            ->callAction(TestAction::make('decline')->table($listing))
            ->assertHasNoErrors();
        $this->assertSame('dismissed', $listing->fresh()->status);
    }

    public function test_marking_bought_stops_the_search(): void
    {
        $listing = Listing::first();
        Livewire::test(ListListings::class)
            ->callAction(TestAction::make('bought')->table($listing))
            ->assertHasNoErrors();
        $this->assertSame('bought', $listing->fresh()->status);
        $this->assertFalse($listing->wishlistItem->fresh()->active);
    }
}
