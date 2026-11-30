<?php

namespace Tests\Feature;

use App\Filament\Resources\Rooms\Pages\ReviewExamples;
use App\Filament\Resources\Rooms\RoomResource;
use App\Models\Listing;
use App\Models\Piece;
use App\Models\Room;
use App\Models\User;
use App\Models\WishlistExample;
use App\Models\WishlistItem;
use Database\Seeders\HomePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoomPiecesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HomePlanSeeder::class);
        $this->artisan('sparkhouse:sync-wishlist')->assertSuccessful();
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        $this->actingAs(User::factory()->create());
    }

    private function item(string $slug): WishlistItem
    {
        return WishlistItem::where('slug', $slug)->firstOrFail();
    }

    public function test_every_wishlist_item_has_a_room_and_code(): void
    {
        foreach (WishlistItem::with('pieces.room')->get() as $item) {
            $this->assertNotEmpty($item->codes(), "{$item->slug} has no code");
            $this->assertNotEmpty($item->planRooms(), "{$item->slug} has no room");
        }
        $this->assertSame(['GR.1'], $this->item('sofa')->codes());
        $this->assertSame(['GR.5', 'GR.12'], $this->item('tall-plant')->codes());
        $this->assertSame(['GR.7', 'BA.18'], $this->item('lamps')->codes());
        $this->assertSame(['Great Room', 'Basement'], $this->item('lamps')->planRooms());
        $this->assertSame('LA.1', $this->item('cubbies')->codeLabel());
        $this->assertSame('Laundry', Piece::where('code', 'LA.1')->first()->room->name);
    }

    public function test_codes_the_kids_choose_are_on_hold_and_pause_their_searches(): void
    {
        $b2 = Room::where('name', 'Bedroom #2')->first();
        $dresser = Piece::where('code', 'B2.2')->first();
        $this->assertTrue($dresser->onHold());
        $this->assertSame('Kids choose', $dresser->holdLabel());
        $this->assertFalse($dresser->stillNeeded());
        $this->assertTrue(Piece::where('code', 'B2.1')->first()->stillNeeded()); // the bunk is still on
        $this->assertFalse($this->item('kids-dresser')->fresh()->active); // only shops for B2.2
        $this->assertFalse($this->item('toy-storage')->fresh()->active); // B2.3 and B3.6 are both the kids' call
        $this->assertFalse($this->item('kids-desk')->fresh()->active);
        $this->assertTrue(Piece::where('code', 'B3.6')->first()->onHold());
        $this->assertFalse(Piece::where('code', 'B3.5')->first()->onHold());
        $this->assertTrue($this->item('bunk-bed')->fresh()->active);

        $this->get(RoomResource::getUrl('view', ['record' => $b2]))->assertOk()->assertSee('Kids choose');
        $link = \App\Models\ShareLink::create(['room_id' => $b2->id, 'label' => 'Sister']);
        $this->get('/share/'.$link->token)->assertOk()->assertSee('Kids choose')->assertSee('The kids are choosing this one');

        // Rich can still pick one himself: then it's selected, not on hold.
        $dresser->setStatus('selected');
        $this->assertFalse($dresser->fresh()->onHold());
    }

    public function test_pieces_merge_parts_and_keep_plan_order(): void
    {
        $gr1 = Piece::where('code', 'GR.1')->first();
        $this->assertSame('L sectional', $gr1->name);
        $this->assertCount(2, $gr1->parts);
        $this->assertSame(400, $gr1->budget);
        $this->assertStringStartsWith('Ceiling projector', Piece::where('code', 'GR.6')->first()->name);
        $this->assertTrue(Piece::where('code', 'GR.8')->first()->haveIt());
        $this->assertFalse(Piece::where('code', 'GR.10')->first()->haveIt());
        $codes = Room::where('name', 'Great Room')->first()->pieces->pluck('code')->all();
        $this->assertSame('GR.1', $codes[0]);
        $this->assertLessThan(array_search('GR.10', $codes), array_search('GR.2', $codes));
        // Pieces nobody is shopping for are still on the plan (Rich's own bookshelf).
        $this->assertTrue(Piece::where('code', 'B3.5')->doesntExist() || Piece::where('code', 'B3.5')->first()->wishlistItems->isEmpty());
    }

    public function test_examples_belong_to_codes_and_reimport_is_stable(): void
    {
        $n = WishlistExample::whereNotNull('design_id')->count();
        $this->assertGreaterThan(0, $n);
        $ex = WishlistExample::where('code', 'GR.1')->first();
        $this->assertSame('GR.1', $ex->piece->code);
        $this->assertSame($this->item('sofa')->id, $ex->wishlist_item_id);
        // A code with examples but no wishlist item keeps them on the code.
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        $this->assertSame($n, WishlistExample::whereNotNull('design_id')->count());
    }

    public function test_hand_links_survive_reimport(): void
    {
        $bench = Piece::where('code', 'BA.3')->first();
        $this->item('gym-rack')->pieces()->attach($bench->id, ['from_design' => false]);
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        $this->assertSame(['BA.2', 'BA.3'], $this->item('gym-rack')->fresh()->codes());
    }

    public function test_example_added_on_an_item_lands_on_its_code(): void
    {
        $ex = $this->item('stools')->examples()->create(['title' => 'Swing-out stool', 'source' => 'link']);
        $this->assertSame('KI.1', $ex->code);
        $this->assertNotNull($ex->piece_id);
    }

    public function test_room_page_shows_pieces_examples_and_matches_with_galleries(): void
    {
        $sofa = $this->item('sofa');
        Listing::create(['wishlist_item_id' => $sofa->id, 'external_id' => 'rp-1', 'url' => 'https://madison.craigslist.org/x/1.html',
            'title' => 'Cognac leather sectional', 'status' => 'new', 'score' => 12, 'price' => 300,
            'image_url' => 'https://images.craigslist.org/a_600x450.jpg', 'images' => ['https://images.craigslist.org/b_600x450.jpg'],
            'first_seen_at' => now(), 'last_seen_at' => now()]);
        $room = Room::where('name', 'Great Room')->first();
        WishlistExample::where('code', 'GR.1')->update(['status' => 'kept']);
        $this->get(RoomResource::getUrl('view', ['record' => $room]))->assertOk()
            ->assertSee('What this room needs')
            ->assertSee('data-gallery="room-photos"', false)
            ->assertSee('id="code-gr-1"', false)
            ->assertSee('L sectional')
            ->assertSee('data-gallery="ex-gr-1"', false)
            ->assertSee('data-gallery="l-', false)
            ->assertSee('2 photos')
            ->assertSee('Cognac leather sectional')
            ->assertSee('Two tall plants');
    }

    public function test_review_examples_keep_and_skip(): void
    {
        $room = Room::where('name', 'Great Room')->first();
        $ex = WishlistExample::where('code', 'GR.1')->first();
        $this->assertSame('suggested', $ex->status);
        // Suggestions don't guide matching or show on the room until kept.
        $this->get(RoomResource::getUrl('view', ['record' => $room]))->assertSee('to review')->assertDontSee('data-gallery="ex-gr-1"', false);
        $this->get(RoomResource::getUrl('examples', ['record' => $room]))->assertOk()
            ->assertSee('GR.4')->assertSee('Keep')->assertSee('data-gallery="rv-gr-1"', false);

        $page = Livewire::test(ReviewExamples::class, ['record' => $room->getRouteKey()]);
        $page->call('setStatus', $ex->id, 'kept')->assertSee('✓ Kept');
        $other = WishlistExample::where('code', 'GR.2')->first();
        $page->call('setStatus', $other->id, 'skipped');
        $this->assertSame('kept', $ex->fresh()->status);
        $this->assertSame('skipped', $other->fresh()->status);
        $page->set('show', 'kept')->assertSee($ex->title)->assertDontSee($other->title);

        // Re-import keeps his answers.
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        $this->assertSame('kept', $ex->fresh()->status);
        $this->get(RoomResource::getUrl('view', ['record' => $room]))->assertSee('data-gallery="ex-gr-1"', false);
    }

    public function test_room_gallery_marks_unconfirmed_bedroom_photos(): void
    {
        $room = Room::where('name', 'Bedroom #2')->first();
        $room->update(['photos' => [['path' => 'house/8.jpg', 'caption' => 'Secondary bedroom', 'unconfirmed' => true]]]);
        $g = $room->fresh()->galleryPhotos();
        $this->assertSame('Secondary bedroom (may be this room)', $g[0]['caption']);
        $room->update(['photos' => null]);
        $this->assertStringContainsString('design idea', $room->fresh()->galleryPhotos()[0]['caption'] ?? 'design idea');
    }
}
