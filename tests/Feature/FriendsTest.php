<?php

namespace Tests\Feature;

use App\Filament\Pages\GetStarted;
use App\Filament\Pages\MyStyle;
use App\Filament\Pages\Swipe;
use App\Filament\Resources\Invites\InviteResource;
use App\Filament\Resources\Invites\Pages\ListInvites;
use App\Filament\Resources\Rooms\RoomResource;
use App\Filament\Resources\WishlistItems\WishlistItemResource;
use App\Mail\FriendMatches;
use App\Models\Invite;
use App\Models\Listing;
use App\Models\User;
use App\Models\WishlistItem;
use App\Services\ListingScorer;
use App\Services\PreferenceLearner;
use Database\Seeders\HomePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class FriendsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HomePlanSeeder::class);
        $this->artisan('sparkhouse:sync-wishlist')->assertSuccessful();
        config(['sparkhouse.craigslist.delay_seconds' => 0, 'sparkhouse.ntfy.topic' => 'test-topic', 'sparkhouse.public_url' => 'https://app.test']);
    }

    private function friendWithSofa(array $user = [], array $item = []): array
    {
        $u = User::factory()->friend()->create($user);
        $i = WishlistItem::withoutGlobalScopes()->create(['user_id' => $u->id, 'kind' => 'sofa', 'name' => 'Sofa or sectional', 'priority' => 2, 'max_price' => 400,
            'queries' => ['sofa'], 'must_any' => ['sofa', 'sectional'], 'active' => true] + $item);

        return [$u, $i];
    }

    public function test_friends_see_upthrift_and_rich_sees_sparkhouse(): void
    {
        [$jen] = $this->friendWithSofa();
        $this->actingAs($jen)->get(Swipe::getUrl())->assertOk()->assertSee('Upthrift')->assertDontSee('Sparkhouse')->assertCookie('upthrift');
        $this->get('/manifest.webmanifest')->assertJsonFragment(['name' => 'Upthrift']);

        auth()->logout();
        $this->get('/login')->assertSee('Sparkhouse');
        $this->withUnencryptedCookie('upthrift', '1')->get('/login')->assertSee('Upthrift');

        // A signed-out friend tapping an email link gets the Upthrift sign-in, then the match.
        $r = $this->get('/swipe?m=5&brand=upthrift');
        $r->assertRedirect()->assertCookie('upthrift', '1', false);
        $this->assertStringContainsString('brand=upthrift', $r->headers->get('Location'));
        $this->get($r->headers->get('Location'))->assertSee('Upthrift')->assertDontSee('Sparkhouse');
        $this->assertStringContainsString('m=5', (string) session('url.intended'));

        $this->actingAs(User::factory()->create())->get('/manifest.webmanifest')->assertJsonFragment(['name' => 'Sparkhouse']);
    }

    public function test_invite_link_makes_one_account_and_starts_setup(): void
    {
        $invite = Invite::create(['label' => 'Jen']);
        $this->get('/join/'.$invite->token)->assertOk()->assertSee('Welcome to Upthrift!');
        $this->post('/join/'.$invite->token, ['name' => 'Jen Smith', 'email' => 'Jen@Example.test', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1'])
            ->assertRedirect(GetStarted::getUrl());
        $jen = User::where('email', 'jen@example.test')->first();
        $this->assertFalse($jen->isOwner());
        $this->assertAuthenticatedAs($jen);
        $this->assertSame($jen->id, $invite->fresh()->user_id);

        // Until setup is done, every page leads back to it.
        $this->get(Swipe::getUrl())->assertRedirect(GetStarted::getUrl());
        $this->get(GetStarted::getUrl())->assertOk();

        // The link works once; unknown links 404.
        auth()->logout();
        $this->get('/join/'.$invite->token)->assertStatus(410);
        $this->post('/join/'.$invite->token, ['name' => 'X', 'email' => 'x@example.test', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1'])->assertStatus(410);
        $this->get('/join/'.str_repeat('a', 32))->assertNotFound();
        $this->assertSame(1, User::where('is_owner', false)->count());
    }

    public function test_setup_wizard_builds_the_wishlist_style_and_search_area(): void
    {
        $jen = User::factory()->create(['is_owner' => false]);
        $jen->forceFill(['is_owner' => false])->save();
        $this->actingAs($jen);

        Livewire::test(GetStarted::class)
            ->fillForm([
                'postal' => '53202', 'craigslist_site' => 'https://milwaukee.craigslist.org', 'radius_miles' => 25,
                'kinds' => ['sofa', 'dresser'], 'other' => ['piano'], 'budget' => 'thrifty',
                'sizes' => ['sofa' => ['w' => 90, 'd' => 40, 'h' => null]],
                'styles' => ['mid_century', 'scandinavian'], 'likes' => ['Velvet'], 'avoid' => ['glass'], 'tall' => true,
            ])
            ->call('submit')
            ->assertHasNoFormErrors();

        $jen->refresh();
        $this->assertNotNull($jen->onboarded_at);
        $this->assertTrue($jen->welcome_due_at->between(now()->addMinutes(29), now()->addMinutes(31)));
        $this->assertSame('https://milwaukee.craigslist.org', $jen->craigslist_site);
        $this->assertStringContainsString('milwaukee', mb_strtolower($jen->area_label));
        $this->assertContains('walnut', $jen->style['positive']);
        $this->assertContains('velvet', $jen->style['positive']);
        $this->assertContains('glass', $jen->style['negative']);
        $this->assertTrue($jen->tall);

        $items = $jen->wishlistItems()->orderBy('id')->get();
        $this->assertSame(['sofa', 'dresser', null], $items->pluck('kind')->all());
        $sofa = $items[0];
        $this->assertSame('sofa-u'.$jen->id, $sofa->slug);
        $this->assertSame(240, $sofa->max_price); // thrifty: 0.6 x $400
        $this->assertSame([90, 40, null], [$sofa->max_length_in, $sofa->max_width_in, $sofa->max_height_in]);
        $this->assertSame('Piano', $items[2]->name);
        $this->assertSame(['piano'], $items[2]->queries);

        // Recalibrate: dropping a piece stops its search; nothing is duplicated.
        Livewire::test(GetStarted::class)
            ->assertFormSet(['kinds' => ['sofa', 'dresser'], 'styles' => ['mid_century', 'scandinavian']])
            ->fillForm(['kinds' => ['sofa'], 'styles' => ['boho']])
            ->call('submit')->assertHasNoFormErrors();
        $this->assertSame(3, $jen->wishlistItems()->count());
        $this->assertFalse($jen->wishlistItems()->where('kind', 'dresser')->first()->active);
        $this->assertContains('rattan', $jen->fresh()->style['positive']);
        $this->assertNotNull($jen->fresh()->onboarded_at);

        $this->get(MyStyle::getUrl())->assertOk()->assertSee('Boho')->assertSee('rattan')->assertSee('Recalibrate');
    }

    public function test_friends_see_only_their_own_search_and_none_of_the_house(): void
    {
        [$jen, $sofa] = $this->friendWithSofa();
        $richSofa = WishlistItem::where('slug', 'sofa')->first();
        Listing::create(['wishlist_item_id' => $sofa->id, 'source' => 'craigslist', 'external_id' => 'cl-1', 'url' => 'https://milwaukee.craigslist.org/1.html', 'title' => 'Walnut sofa', 'price' => 200, 'score' => 9, 'status' => 'new', 'first_seen_at' => now(), 'last_seen_at' => now()]);
        Listing::create(['wishlist_item_id' => $richSofa->id, 'source' => 'craigslist', 'external_id' => 'cl-2', 'url' => 'https://madison.craigslist.org/2.html', 'title' => 'Rich sectional', 'price' => 300, 'score' => 9, 'status' => 'new', 'first_seen_at' => now(), 'last_seen_at' => now()]);

        $this->actingAs($jen);
        $this->assertSame([$sofa->id], WishlistItem::pluck('id')->all());
        $this->assertSame(['Walnut sofa'], Listing::pluck('title')->all());
        $this->get(Swipe::getUrl())->assertOk()->assertSee('Walnut sofa')->assertDontSee('Rich sectional')->assertDontSee('Ask Claude');
        $this->get(WishlistItemResource::getUrl('index'))->assertOk()->assertSee('Sofa or sectional');
        $this->get(RoomResource::getUrl('index'))->assertForbidden();
        $this->get(InviteResource::getUrl('index'))->assertForbidden();
        $this->get('/house')->assertForbidden();
        $this->get('/')->assertRedirect(Swipe::getUrl());
        $this->get(WishlistItemResource::getUrl('edit', ['record' => $richSofa]))->assertNotFound();

        // Rich doesn't see Jen's search either.
        $this->actingAs(User::factory()->create());
        $this->assertNotContains($sofa->id, WishlistItem::pluck('id')->all());
        $this->assertSame(['Rich sectional'], Listing::pluck('title')->all());
    }

    public function test_friends_items_score_with_their_style_and_without_richs_house(): void
    {
        [$jen, $sofa] = $this->friendWithSofa();
        $scorer = app(ListingScorer::class);
        $L = fn ($t) => ['title' => $t, 'body' => '', 'price' => 200, 'location' => 'fitchburg'];

        $mcm = $scorer->score($L('Mid century walnut sofa 84" x 36"'), $sofa);
        $this->assertContains('fits the style: walnut', $mcm['reasons']);
        $this->assertNotContains('close by', $mcm['reasons']); // Rich's nearby towns don't count for her
        $this->assertSame('n/a', $mcm['fit']['tall']['status']);  // she didn't ask for tall-friendly
        $glossy = $scorer->score($L('Glossy white sofa'), $sofa);
        $this->assertContains('style clash: glossy white', $glossy['reasons']);

        $jen->update(['tall' => true]);
        $small = $scorer->score($L('Apartment size sofa'), $sofa->fresh());
        $this->assertContains('may be small for a tall person', $small['reasons']);
        $this->assertStringNotContainsString("6'5", json_encode($small));

        // Too big for the size she gave.
        $sofa->update(['max_length_in' => 80]);
        $big = $scorer->score($L('Walnut sofa 96" x 38"'), $sofa->fresh());
        $this->assertSame('too_big', $big['fit']['status']);
    }

    public function test_swipes_teach_each_person_separately(): void
    {
        [$jen, $sofa] = $this->friendWithSofa();
        $this->actingAs($jen);
        foreach ([1, 2] as $n) {
            $l = Listing::create(['wishlist_item_id' => $sofa->id, 'source' => 'craigslist', 'external_id' => "cl-{$n}", 'url' => "https://x.test/{$n}", 'title' => "Pink velvet sofa {$n}", 'price' => 100, 'score' => 8, 'status' => 'new', 'first_seen_at' => now(), 'last_seen_at' => now()]);
            app(PreferenceLearner::class)->record($l, 'decline', ['wrong_style']);
        }
        $this->assertArrayHasKey('pink', PreferenceLearner::current($jen->id)['dislikes']);
        $this->assertArrayNotHasKey('pink', PreferenceLearner::current()['dislikes'] ?? []);
    }

    public function test_first_search_runs_in_their_area_and_the_email_follows(): void
    {
        Mail::fake();
        [$jen, $sofa] = $this->friendWithSofa(['welcome_due_at' => now()->addMinutes(30)]);
        $page = '<ol><li class="cl-static-search-result"><a href="https://milwaukee.craigslist.org/fuo/d/mcm/7900000001.html"><div class="title">Mid century walnut sofa, solid wood</div><div class="details"><div class="price">$150</div><div class="location">Milwaukee</div></div></a></li></ol>';
        Http::fake([
            'milwaukee.craigslist.org/search/*' => Http::response($page),
            'milwaukee.craigslist.org/fuo/*' => Http::response('<section id="postingbody">Mid century walnut sofa, 84" x 35". Smoke free.</section>'),
            'ntfy.sh/*' => Http::response('{}'),
        ]);

        $this->artisan('sparkhouse:friends')->assertSuccessful();
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'milwaukee.craigslist.org/search/fua') && str_contains($r->url(), 'postal=53202'));
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'madison.craigslist.org'));
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'ntfy')); // phone alerts are Rich's
        $match = Listing::withoutGlobalScopes()->where('wishlist_item_id', $sofa->id)->first();
        $this->assertSame('new', $match->status);
        $this->assertNotNull($jen->fresh()->first_search_at);
        Mail::assertNothingSent(); // not due yet

        $this->travel(31)->minutes();
        $this->artisan('sparkhouse:friends')->assertSuccessful();
        Mail::assertSent(FriendMatches::class, fn (FriendMatches $m) => $m->hasTo($jen->email) && $m->welcome && $m->matches->pluck('id')->all() === [$match->id]);
        $this->assertNotNull($jen->fresh()->welcome_sent_at);
        $html = (new FriendMatches($jen->fresh(), collect([$match->load('wishlistItem')]), true))->render();
        $this->assertStringContainsString('Start swiping', $html);
        $this->assertStringContainsString('https://app.test/swipe?brand=upthrift', $html);
        $this->assertStringContainsString('Upthrift', $html);
        $this->assertStringContainsString('https://app.test/swipe?m='.$match->id.'&amp;brand=upthrift', $html);

        // That link opens the match on its own card, even when others score higher.
        Listing::withoutGlobalScopes()->create(['wishlist_item_id' => $sofa->id, 'source' => 'craigslist', 'external_id' => 'cl-top', 'url' => 'https://x.test/top', 'title' => 'Top scorer sofa', 'price' => 100, 'score' => 15, 'status' => 'new', 'notified_at' => now(), 'first_seen_at' => now(), 'last_seen_at' => now()]);
        $this->actingAs($jen->fresh());
        Livewire::withQueryParams(['m' => $match->id])->test(Swipe::class)->assertSee($match->title)->assertDontSee('Top scorer sofa');
        Livewire::withQueryParams([])->test(Swipe::class)->assertSee('Top scorer sofa');

        // "Contact seller" in the email keeps the match and opens the seller sheet with the note ready.
        $this->assertStringContainsString('https://app.test/swipe?contact='.$match->id.'&amp;brand=upthrift', $html);
        $this->assertStringContainsString('Contact seller', $html);
        $this->assertStringContainsString('View listing', $html);
        Livewire::withQueryParams(['contact' => $match->id])->test(Swipe::class)->assertSet('contactFor', $match->id)->assertSee('still available');
        Livewire::withQueryParams([]);
        $this->assertSame('interested', $match->fresh()->status);
        // Someone else's listing id does nothing.
        $other = Listing::withoutGlobalScopes()->create(['wishlist_item_id' => WishlistItem::withoutGlobalScopes()->whereNull('user_id')->value('id'), 'source' => 'craigslist', 'external_id' => 'cl-rich', 'url' => 'https://x.test/rich', 'title' => 'Rich only', 'price' => 10, 'score' => 9, 'status' => 'new', 'notified_at' => now(), 'first_seen_at' => now(), 'last_seen_at' => now()]);
        Livewire::withQueryParams(['contact' => $other->id])->test(Swipe::class)->assertSet('contactFor', null);
        Livewire::withQueryParams([]);
        $this->assertSame('new', $other->fresh()->status);

        // Sent once; the evening roundup only has new strong matches.
        $this->artisan('sparkhouse:friends')->assertSuccessful();
        $this->artisan('sparkhouse:friends --digest')->assertSuccessful();
        Mail::assertSentCount(1);
    }

    public function test_rich_makes_invites_and_can_turn_one_off(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(ListInvites::class)->callAction('invite', ['label' => 'Jen'])->assertHasNoActionErrors();
        $invite = Invite::first();
        $this->assertSame('Jen', $invite->label);
        $this->assertStringStartsWith('https://app.test/join/', $invite->url());

        [$jen] = $this->friendWithSofa(['invite_id' => $invite->id]);
        $invite->update(['user_id' => $jen->id, 'used_at' => now()]);
        Livewire::test(ListInvites::class)->assertSee('Searching')->callTableAction('off', $invite);
        $this->assertFalse($jen->fresh()->canAccessPanel(filament()->getPanel('admin')));
    }
}
