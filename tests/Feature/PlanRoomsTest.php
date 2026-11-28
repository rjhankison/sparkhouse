<?php

namespace Tests\Feature;

use App\Filament\Pages\House;
use App\Filament\Resources\WishlistItems\Pages\ListWishlistItems;
use App\Models\Listing;
use App\Models\Room;
use App\Models\User;
use App\Models\WishlistItem;
use App\Services\Chat\ListingAdvisor;
use App\Services\DesignImporter;
use App\Services\RoomFit;
use App\Services\RoomSuggester;
use App\Support\PlanRooms;
use Database\Seeders\HomePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Rich's rule: every room the app names is a room as the floor plan on the House page labels it. */
class PlanRoomsTest extends TestCase
{
    use RefreshDatabase;

    private const PLAN = ['Front Porch', 'Great Room', 'Dining', 'Kitchen', 'Laundry', 'Garage', 'Primary Suite', 'Bedroom #2', 'Bedroom #3', 'Basement'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HomePlanSeeder::class);
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
    }

    private function assertPlanRoom(?string $name, string $where): void
    {
        $this->assertContains($name, self::PLAN, "{$where} names \"{$name}\", which isn't a room on the floor plan.");
    }

    public function test_the_list_matches_the_floor_plan_labels(): void
    {
        $this->assertSame(self::PLAN, PlanRooms::names());
        $this->assertSame('/house#room-bedroom-2', PlanRooms::url('Bedroom #2'));
        $this->assertSame("10' 0\" x 11' 6\"", PlanRooms::ROOMS['Bedroom #2']['size']);
    }

    public function test_no_invented_rooms_anywhere(): void
    {
        foreach (DesignImporter::ROOM_MAP as $id => $name) {
            $this->assertPlanRoom($name, "Design room {$id}");
        }
        foreach (Room::pluck('name') as $name) {
            $this->assertPlanRoom($name, 'Rooms table');
        }
        $photos = json_decode(file_get_contents(database_path('seeders/data/house-photos.json')), true);
        foreach ($photos['photos'] as $p) {
            foreach ($p['rooms'] as $name) {
                $this->assertPlanRoom($name, "House photo {$p['n']}");
            }
        }
        foreach (WishlistItem::all() as $item) {
            foreach (array_filter(explode(', ', (string) $item->area)) as $name) {
                $this->assertPlanRoom($name, "Wishlist {$item->slug} label");
            }
            $s = app(RoomSuggester::class)->suggest(['title' => $item->name, 'body' => ''], $item);
            if ($s['room'] !== null) {
                $this->assertPlanRoom($s['room'], "Suggestion for {$item->slug}");
            }
            $fit = app(RoomFit::class)->check('80" x 40" x 60"', $item);
            if ($fit['room'] !== null) {
                $this->assertPlanRoom($fit['room'], "Fit for {$item->slug}");
            }
        }
    }

    public function test_room_names_link_to_the_house_page(): void
    {
        $this->actingAs(User::factory()->create());
        $html = $this->get(House::getUrl())->assertOk()->assertSee('Rooms on the plan')->getContent();
        foreach (self::PLAN as $name) {
            $this->assertStringContainsString('id="'.PlanRooms::anchor($name).'"', $html);
        }
        $this->assertStringContainsString('Bedroom #2', $html);
    }

    public function test_ask_claude_uses_only_plan_names(): void
    {
        $text = app(ListingAdvisor::class)->system()[0]['text'];
        foreach (self::PLAN as $name) {
            $this->assertStringContainsString($name, $text);
        }
        foreach (['Bedroom 2 (kids)', "Kids' room (BR2)", 'Entry drop zone', 'Kitchen and dining', 'Primary bedroom', 'Great room'] as $old) {
            $this->assertStringNotContainsString("- {$old} (", $text, "Prompt lists the old room name {$old}");
        }
        $this->assertStringContainsString("Don't invent rooms", $text);
    }

    public function test_old_names_are_renamed_on_upgrade(): void
    {
        $kids = Room::where('name', 'Bedroom #2')->first();
        $kids->update(['name' => 'Bedroom 2 (kids)']);
        Room::where('name', 'Dining')->delete();
        Room::where('name', 'Kitchen')->update(['name' => 'Kitchen and dining', 'style_images' => ['style/kitchen.png', 'style/dining.png']]);
        $bunk = WishlistItem::where('slug', 'bunk-bed')->first();
        $l = Listing::create(['wishlist_item_id' => $bunk->id, 'external_id' => 'x1', 'url' => 'https://example.test/1', 'title' => 'Bunk', 'status' => 'new', 'first_seen_at' => now(), 'last_seen_at' => now(),
            'suggested_room' => 'Bedroom 2 (kids)', 'fit' => ['status' => 'fits', 'label' => 'Fits Bedroom 2 (kids)', 'notes' => ['Fits the spot in the Bedroom 2 (kids).'], 'slot' => null, 'room' => 'Bedroom 2 (kids)']]);

        (include database_path('migrations/2026_11_28_000014_rename_rooms_to_floor_plan.php'))->up();

        $this->assertSame('Bedroom #2', $kids->fresh()->name);
        $this->assertSame(['style/kitchen.png'], Room::where('name', 'Kitchen')->first()->style_images);
        $this->assertSame(['style/dining.png'], Room::where('name', 'Dining')->first()->style_images);
        $this->assertSame('Dining', WishlistItem::where('slug', 'dining')->first()->room->name);
        $l->refresh();
        $this->assertSame('Bedroom #2', $l->suggested_room);
        $this->assertSame('Fits Bedroom #2', $l->fit['label']);
        $this->assertSame('Bedroom #2', $l->fit['room']);
    }

    public function test_items_show_their_design_codes(): void
    {
        $sofa = WishlistItem::where('slug', 'sofa')->first();
        $this->assertSame(['GR.1'], $sofa->codes());
        $this->assertSame('GR.1 L sectional', $sofa->label());
        $this->assertSame(['LA.1'], WishlistItem::where('slug', 'cubbies')->first()->codes());
        $this->assertSame('GR.3 Media stand', WishlistItem::where('slug', 'coffee-tv')->first()->label());
        $this->assertSame(['GR.13'], WishlistItem::where('slug', 'hdmi-run')->first()->codes());
        $this->assertSame(['GR.6'], WishlistItem::where('slug', 'projector')->first()->codes());
        $this->actingAs(User::factory()->create());
        $this->get(House::getUrl())->assertSee('GR.1 L sectional');
        Livewire::test(ListWishlistItems::class)->assertSee('B2.1');
    }

    public function test_sync_adds_only_new_wishlist_items(): void
    {
        WishlistItem::where('slug', 'dining-rug')->delete();
        WishlistItem::where('slug', 'sofa')->update(['max_price' => 999]);
        $this->artisan('sparkhouse:sync-wishlist')->expectsOutputToContain('dining-rug')->assertSuccessful();
        $this->assertSame('Dining', WishlistItem::where('slug', 'dining-rug')->first()->room->name);
        $this->assertSame(999, WishlistItem::where('slug', 'sofa')->first()->max_price);
    }

    public function test_fit_notes_use_feet_and_inches(): void
    {
        $fit = app(RoomFit::class)->check('Bunk bed 80" x 57" x 65" tall', WishlistItem::where('slug', 'bunk-bed')->first());
        $this->assertStringStartsWith("6'8\" x 4'9\" (80\" x 57\") fits the full-over-full steel bunk spot (6'10\" x 5') in the Bedroom #2.", $fit['notes'][0]);
        $this->assertStringNotContainsString('about under', \App\Services\RoomFit::share(10, 10, 336, 300));
    }
}
