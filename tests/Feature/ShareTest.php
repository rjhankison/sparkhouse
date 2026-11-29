<?php

namespace Tests\Feature;

use App\Filament\Resources\Finds\FindResource;
use App\Filament\Resources\Finds\Pages\ListFinds;
use App\Filament\Resources\Rooms\Pages\ViewRoom;
use App\Models\Find;
use App\Models\Listing;
use App\Models\Piece;
use App\Models\Room;
use App\Models\ShareLink;
use App\Models\User;
use App\Models\WishlistExample;
use App\Models\WishlistItem;
use Database\Seeders\HomePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ShareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HomePlanSeeder::class);
        $this->artisan('sparkhouse:sync-wishlist')->assertSuccessful();
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        config(['sparkhouse.ntfy.topic' => 'test-topic', 'sparkhouse.ntfy.server' => 'https://ntfy.test', 'sparkhouse.public_url' => 'https://share.test']);
        Http::fake(['ntfy.test/*' => Http::response('ok')]);
        Storage::fake('public');
        WishlistExample::where('code', 'GR.1')->update(['status' => 'kept']);
    }

    private function greatRoom(): Room
    {
        return Room::where('name', 'Great Room')->first();
    }

    public function test_room_link_shows_needs_and_kept_looks_only(): void
    {
        $link = ShareLink::create(['room_id' => $this->greatRoom()->id, 'label' => 'Sister']);
        $this->assertSame(24, strlen($link->token));
        $res = $this->get('/share/'.$link->token)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $res->assertSee('Great Room: what we')->assertSee('GR.1')->assertSee('L sectional')->assertSee('I found one')
            ->assertSee('data-lb="ex-gr-1"', false)->assertSee('Examples of the look coming soon')
            ->assertSee('data-lb="room-photos"', false);
        // Private things stay private: no address, budgets (off by default), notes, matches or the rest of the app.
        $res->assertSee('2741 Spark St')->assertDontSee('Evoke')->assertDontSee('Up to $400')->assertDontSee('/swipe')->assertDontSee('Smoke- and pet-free');
        $link->update(['show_budget' => true]);
        $this->get('/share/'.$link->token)->assertSee('Up to $400');
        $link->update(['active' => false]);
        $this->get('/share/'.$link->token)->assertNotFound();
        $this->get('/share/notarealtokennotarealtoken')->assertNotFound();
        $this->get('/rooms/'.$this->greatRoom()->id)->assertRedirect(); // the app itself still needs a login
    }

    public function test_house_link_lists_rooms_and_opens_each(): void
    {
        $link = ShareLink::create(['label' => 'Sister']);
        $this->get('/share/'.$link->token)->assertOk()->assertSee('The new house')
            ->assertSee('Great Room')->assertSee('Bedroom #2')->assertSee('/share/'.$link->token.'/bedroom-2', false)
            ->assertSee('Dec 2 to Dec 17')->assertSee('2741 Spark St')
            ->assertSee('still needed')->assertSee('class="room "', false)->assertSee('class="room later"', false)->assertSee('not planned yet')->assertDontSee('Front Porch');
        $this->assertTrue($this->greatRoom()->reviewed);
        $this->assertFalse(Room::where('name', 'Bedroom #2')->first()->reviewed);
        $this->get('/share/'.$link->token.'/bedroom-2')->assertOk()->assertSee('Bedroom #2: what we')->assertSee('planned this room yet')->assertSee('B2.1')->assertSee('The whole house');
        $this->get('/share/'.$link->token.'/attic')->assertNotFound();
        // A room link can't open other rooms.
        $room = ShareLink::create(['room_id' => $this->greatRoom()->id]);
        $this->get('/share/'.$room->token.'/bedroom-2')->assertNotFound();
    }

    public function test_sending_a_find_notifies_rich_and_waits_for_review(): void
    {
        $link = ShareLink::create(['label' => 'Sister']);
        $this->postJson('/share/'.$link->token.'/finds', ['code' => 'GR.1', 'note' => 'Rust tweed L sectional at Goodwill, 104 x 38', 'price' => 180,
            'from_name' => 'Amy', 'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]])->assertOk();
        $find = Find::first();
        $this->assertSame('pending', $find->status);
        $this->assertSame('GR.1', $find->code);
        $this->assertSame($this->greatRoom()->id, $find->room_id);
        $this->assertCount(2, $find->photos);
        Storage::disk('public')->assertExists($find->photos[0]);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'test-topic') && str_contains($r->header('Title')[0], 'Amy found something: GR.1')
            && str_starts_with($r->header('Attach')[0], 'https://share.test/storage/finds/'));

        // Needs a link or a photo, a code from the shared rooms, and only real images.
        $this->postJson('/share/'.$link->token.'/finds', ['code' => 'GR.1', 'note' => 'nothing'])->assertStatus(422);
        $this->postJson('/share/'.$link->token.'/finds', ['code' => 'ZZ.9', 'url' => 'https://x.test'])->assertStatus(422);
        $this->postJson('/share/'.$link->token.'/finds', ['code' => 'GR.1', 'photos' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]])->assertStatus(422);
        $roomOnly = ShareLink::create(['room_id' => $this->greatRoom()->id]);
        $this->postJson('/share/'.$roomOnly->token.'/finds', ['code' => 'B2.1', 'url' => 'https://x.test/bunk'])->assertStatus(422);
        // Bots filling the hidden field get a thank-you and nothing is saved.
        $this->postJson('/share/'.$link->token.'/finds', ['code' => 'GR.1', 'url' => 'https://spam.test', 'website' => 'spam'])->assertOk();
        $this->assertSame(1, Find::count());
    }

    public function test_fun_find_needs_no_code_and_can_be_assigned_later(): void
    {
        $this->actingAs(User::factory()->create());
        $link = ShareLink::create(['label' => 'Sister']);
        $this->get('/share/'.$link->token)->assertOk()->assertSee('Found something fun?')->assertSee('No idea, Rich can decide');
        $this->get($link->roomPath($this->greatRoom()))->assertOk()->assertSee('Something else for the Great Room?');

        // No code, no room: just a fun find.
        $this->postJson('/share/'.$link->token.'/finds', ['url' => 'https://x.test/lamp', 'note' => 'Cool vintage lamp', 'from_name' => 'Amy'])->assertOk();
        // A guess at the room, from the house page or a room page.
        $this->postJson('/share/'.$link->token.'/finds', ['room' => ShareLink::slug($this->greatRoom()), 'photos' => [UploadedFile::fake()->image('m.jpg')]])->assertOk();
        $this->postJson('/share/'.$link->token.'/finds', ['room' => 'garden-shed', 'url' => 'https://x.test/y'])->assertStatus(422);
        [$lamp, $mirror] = Find::orderBy('id')->get();
        $this->assertNull($lamp->code);
        $this->assertNull($lamp->room_id);
        $this->assertSame($this->greatRoom()->id, $mirror->room_id);
        $this->assertNull($mirror->piece_id);
        Http::assertSent(fn ($r) => str_contains($r->header('Title')[0] ?? '', 'Amy sent a fun find'));
        Http::assertSent(fn ($r) => str_contains($r->header('Title')[0] ?? '', 'fun find (maybe for the Great Room)'));

        $this->get(FindResource::getUrl('index'))->assertOk()->assertSee('Fun find')->assertSee('not sure where it goes');
        $lampPiece = Piece::where('code', 'GR.7')->first();
        Livewire::test(ListFinds::class)
            ->assertTableActionHidden('example', $lamp)->assertTableActionHidden('pick', $lamp)
            ->callTableAction('assign', $lamp, ['piece_id' => $lampPiece->id])
            ->assertHasNoTableActionErrors();
        $lamp->refresh();
        $this->assertSame('GR.7', $lamp->code);
        $this->assertSame($lampPiece->room_id, $lamp->room_id);
        Livewire::test(ListFinds::class)->assertTableActionVisible('pick', $lamp)->assertTableActionVisible('example', $lamp);
    }

    public function test_finds_are_rate_limited_per_link(): void
    {
        $link = ShareLink::create(['label' => 'Sister']);
        foreach (range(1, 10) as $i) {
            $this->postJson('/share/'.$link->token.'/finds', ['code' => 'GR.4', 'url' => "https://x.test/{$i}"])->assertOk();
        }
        $this->postJson('/share/'.$link->token.'/finds', ['code' => 'GR.4', 'url' => 'https://x.test/11'])->assertStatus(429);
    }

    public function test_review_puts_a_find_in_swipe_or_keeps_it_as_example(): void
    {
        $this->actingAs(User::factory()->create());
        $link = ShareLink::create(['label' => 'Sister']);
        $this->postJson('/share/'.$link->token.'/finds', ['code' => 'GR.1', 'url' => 'https://www.facebook.com/marketplace/item/1', 'note' => 'Olive fabric sectional, like new', 'price' => 150])->assertOk();
        $this->postJson('/share/'.$link->token.'/finds', ['code' => 'GR.10', 'photos' => [UploadedFile::fake()->image('basket.jpg')], 'note' => 'Woven basket'])->assertOk();
        [$sofa, $basket] = Find::orderBy('id')->get();

        $this->get(FindResource::getUrl('index'))->assertOk()->assertSee('Olive fabric sectional');
        Livewire::test(ListFinds::class)
            ->assertTableActionVisible('swipe', $sofa)->assertTableActionHidden('swipe', $basket)
            ->callTableAction('swipe', $sofa)
            ->callTableAction('example', $basket);
        $listing = Listing::where('source', 'friend')->first();
        $this->assertSame('new', $listing->status);
        $this->assertStringStartsWith("Sister's find", $listing->title);
        $this->assertContains('found by Sister', $listing->reasons);
        $this->assertSame('approved', $sofa->fresh()->status);
        $this->assertSame($listing->id, $sofa->fresh()->listing_id);
        $ex = WishlistExample::where('source', 'friend')->first();
        $this->assertSame('GR.10', $ex->code);
        $this->assertSame('kept', $ex->status);
    }

    public function test_marking_codes_updates_the_counters_and_pauses_searches(): void
    {
        $this->actingAs(User::factory()->create());
        $room = $this->greatRoom();
        $before = $room->pieceCounts();
        $this->assertSame(14, $before['total']);
        $gr1 = Piece::where('code', 'GR.1')->first();
        Livewire::test(ViewRoom::class, ['record' => $room->getRouteKey()])
            ->assertSee('pieces still needed')
            ->call('setPieceStatus', $gr1->id, 'selected');
        $this->assertSame('selected', $gr1->fresh()->status);
        $this->assertSame($before['needed'] - 1, $room->fresh()->pieceCounts()['needed']);
        // The sofa search pauses, and comes back if GR.1 is needed again.
        $sofa = WishlistItem::where('slug', 'sofa')->first();
        $this->assertFalse($sofa->fresh()->active);
        // Tall plants shop for GR.5 and GR.12: still searching until both are done.
        Piece::where('code', 'GR.5')->first()->setStatus('not_needed');
        $this->assertTrue(WishlistItem::where('slug', 'tall-plant')->first()->active);

        $link = ShareLink::create(['room_id' => $room->id]);
        $this->get('/share/'.$link->token)->assertSee(($before['needed'] - 2).'</strong> of 14 pieces still needed', false)
            ->assertSee('Found')->assertSee('Not needed anymore');
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        $this->assertSame('selected', $gr1->fresh()->status); // re-import keeps his call

        $gr1->fresh()->setStatus('needed');
        $this->assertTrue($sofa->fresh()->active);
    }

    public function test_selected_piece_shows_in_the_room(): void
    {
        $this->actingAs(User::factory()->create());
        $room = $this->greatRoom();
        $gr2 = Piece::where('code', 'GR.2')->first();
        $item = WishlistItem::where('slug', 'coffee-table')->first();
        $l = Listing::create(['wishlist_item_id' => $item->id, 'external_id' => 'sel-1', 'url' => 'https://madison.craigslist.org/x/9.html',
            'title' => 'Reclaimed wood and steel coffee table 32 x 32', 'status' => 'interested', 'score' => 12, 'price' => 60,
            'image_url' => 'https://images.craigslist.org/c_600x450.jpg', 'first_seen_at' => now(), 'last_seen_at' => now()]);
        Livewire::test(ViewRoom::class, ['record' => $room->getRouteKey()])
            ->mountAction('selectPiece', ['piece' => $gr2->id])
            ->setActionData(['listing_id' => $l->id, 'price' => 55, 'note' => 'Picking it up Saturday'])
            ->callMountedAction()->assertHasNoActionErrors()
            ->assertSee('Furniture selected')->assertSee('Reclaimed wood and steel coffee table')->assertSee('$55');
        $gr2->refresh();
        $this->assertSame('selected', $gr2->status);
        $this->assertSame($l->id, $gr2->selected_listing_id);
        $this->assertSame(['https://images.craigslist.org/c_600x450.jpg'], $gr2->selection()['photos']);

        // The shared page shows it too, without the price paid.
        $link = ShareLink::create(['room_id' => $room->id]);
        $this->get('/share/'.$link->token)->assertSee('Furniture selected')->assertSee('Reclaimed wood and steel coffee table')
            ->assertSee('data-lb="sel-gr-2"', false)->assertDontSee('$55');

        // A family find can be the pick too; going back to Needed clears it.
        $find = Find::create(['share_link_id' => $link->id, 'piece_id' => $gr2->id, 'code' => 'GR.2', 'note' => 'Steel X-frame table', 'url' => 'https://x.test/t']);
        Livewire::test(ListFinds::class)->callTableAction('pick', $find);
        $this->assertSame($find->id, $gr2->fresh()->selected_find_id);
        $this->assertSame('Steel X-frame table', $gr2->fresh()->selection()['title']);
        $gr2->fresh()->setStatus('needed');
        $this->assertNull($gr2->fresh()->selected_find_id);
        $this->assertNull($gr2->fresh()->selection());
    }

    public function test_share_modal_shows_both_links_and_can_turn_one_off(): void
    {
        $this->actingAs(User::factory()->create());
        $room = $this->greatRoom();
        $house = ShareLink::create(['label' => 'Sister']);
        $page = Livewire::test(ViewRoom::class, ['record' => $room->getRouteKey()])
            ->mountAction('share')
            ->assertMountedActionModalSee(['This room', 'The whole house', $house->url(), 'Copy link', 'Turn off']);
        $roomLink = ShareLink::where('room_id', $room->id)->first();
        $page->assertMountedActionModalSee($roomLink->url());
        $this->assertSame(1, ShareLink::whereNull('room_id')->count()); // reuses the house link already sent
        $page->call('turnOffShare', $roomLink->id);
        $this->assertFalse($roomLink->fresh()->active);
        $this->get('/share/'.$roomLink->token)->assertNotFound();
    }
}
