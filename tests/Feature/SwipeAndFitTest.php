<?php

namespace Tests\Feature;

use App\Filament\Pages\Style;
use App\Filament\Pages\Swipe;
use App\Filament\Resources\Listings\Pages\ListListings;
use App\Http\Responses\LoginResponse;
use App\Models\Listing;
use App\Models\ListingFeedback;
use App\Models\User;
use App\Models\WishlistItem;
use App\Services\Chat\ClaudeChat;
use App\Services\Craigslist;
use App\Services\ListingScorer;
use App\Services\PreferenceLearner;
use App\Services\RoomFit;
use App\Services\SellerMessage;
use App\Services\TallFit;
use App\Services\UpgradeAdvisor;
use Database\Seeders\HomePlanSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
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

    public function test_craigslist_details_show_on_the_card_and_older_postings_parse_too(): void
    {
        $this->listing('bunk-bed', 'Kids bunk bed', ['details' => ['condition' => 'new', 'make / manufacturer' => 'Harriet Bee', 'model name / number' => 'Even Kids Bunk bed', 'size / dimensions' => '80x42x65']]);
        Livewire::test(Swipe::class)->assertSeeInOrder(['Condition', 'New', 'Make', 'Harriet Bee', 'Model', 'Even Kids Bunk bed', 'Size', '80x42x65']);

        $old = '<p class="attrgroup"><span>condition: <b>like new</b></span><br><span>make / manufacturer: <b>IKEA</b></span></p>';
        $this->assertSame(['condition' => 'like new', 'make / manufacturer' => 'IKEA'], app(\App\Services\Craigslist::class)->parseDetails($old));
        $this->assertSame([], app(\App\Services\Craigslist::class)->parseDetails('<section id="postingbody">Nothing here</section>'));
    }

    public function test_details_backfill_fills_older_matches_and_rescoring_uses_them(): void
    {
        config(['sparkhouse.craigslist.delay_seconds' => 0]);
        $l = $this->listing('bunk-bed', 'Kids bunk bed', ['score' => 12]);
        \Illuminate\Support\Facades\Http::fake(['madison.craigslist.org/*' => \Illuminate\Support\Facades\Http::response(file_get_contents(base_path('tests/fixtures/craigslist-posting.html')))]);
        $this->artisan('sparkhouse:fetch-details')->assertSuccessful();
        $l->refresh();
        $this->assertSame('Harriet Bee', $l->details['make / manufacturer']);
        $this->assertContains('condition: new', $l->reasons);
        // Already checked: not fetched again.
        $this->artisan('sparkhouse:fetch-details')->assertSuccessful();
        \Illuminate\Support\Facades\Http::assertSentCount(1);
    }

    public function test_contacted_tab_lists_messaged_sellers_and_marks_sold(): void
    {
        $a = $this->listing('sofa', 'Beautiful Sectional Couch', ['status' => 'interested', 'contacted_at' => now()->subHour(), 'seller_phone' => '+16088864598']);
        $b = $this->listing('sofa', 'Gray sofa', ['status' => 'interested']);
        $c = $this->listing('sofa', 'Low score couch', ['status' => 'later', 'score' => 1, 'contacted_at' => now()]);

        $page = Livewire::test(\App\Filament\Resources\Listings\Pages\ListListings::class)->set('activeTab', 'contacted')
            ->assertCanSeeTableRecords([$a, $c])->assertCanNotSeeTableRecords([$b])->assertSee('(608) 886-4598');
        Livewire::test(\App\Filament\Resources\Listings\Pages\ListListings::class)->callTableAction('contacted', $b);
        $page = Livewire::test(\App\Filament\Resources\Listings\Pages\ListListings::class)->set('activeTab', 'contacted')->assertCanSeeTableRecords([$b, $c, $a], inOrder: true);
        $this->assertNotNull($b->fresh()->contacted_at);

        // Sold ones stay in Contacted (at the bottom) but leave the Matches list.
        $page->callTableAction('sold', $a)->assertCanSeeTableRecords([$a]);
        $this->assertSame('sold', $a->fresh()->status);
        Livewire::test(\App\Filament\Resources\Listings\Pages\ListListings::class)->assertCanNotSeeTableRecords([$a])->assertCanSeeTableRecords([$b]);
    }

    public function test_keeping_opens_the_contact_the_seller_sheet(): void
    {
        $l = $this->listing('sofa', 'Rust tweed sectional', ['body' => 'Great shape. Call or text 608-555-0142.']);
        Livewire::test(Swipe::class)
            ->call('keep', $l->id)
            ->assertSet('contactFor', $l->id)
            ->assertSee('Message the seller?')
            ->assertSee('Is your rust tweed sectional still available?')
            ->assertSee('Text (608) 555-0142')->assertSee('sms:+16085550142&amp;body=', false)
            ->assertSee('chat on Craigslist')
            ->assertSee('copy</strong> next to the email', false)
            ->call('contacted', $l->id)
            ->assertSet('contactFor', null);
        $this->assertNotNull($l->fresh()->contacted_at);
        $this->assertSame('interested', $l->fresh()->status);

        // No phone: get it from Craigslist's Reply panel and paste it; then Text is the first button.
        $m = $this->listing('sofa', 'Gray sofa');
        $page = Livewire::test(Swipe::class)->call('keep', $m->id)
            ->assertDontSee('Text (')->assertSee('Get their number (or email)')->assertSee('Copy message &amp; chat on Craigslist', false)
            ->call('saveSellerContact', $m->id, ' (608) 886-4598 ')
            ->assertSee('Text (608) 886-4598')->assertSee('sms:+16088864598&amp;body=', false)->assertDontSee('Get their number (or email)');
        $this->assertSame('+16088864598', $m->fresh()->seller_phone);
        $page->call('saveSellerContact', $m->id, 'bd76abc@sale.craigslist.org')
            ->assertSee('Email the seller')->assertSee('mailto:bd76abc@sale.craigslist.org?subject=', false)->assertDontSee('next to the email');
        $this->assertSame('bd76abc@sale.craigslist.org', $m->fresh()->seller_email);
        $page->call('saveSellerContact', $m->id, 'hello there')->assertNotified();
        $page->call('forgetSellerContact', $m->id, 'seller_phone')->assertDontSee('Text (608)');
        $page->call('closeContact')->assertSet('contactFor', null);
        $this->assertNull($m->fresh()->contacted_at);

        // Someone else's listing can't be changed.
        $this->assertNull(\App\Services\SellerMessage::parseContact('call me'));
        $this->assertSame(['seller_phone' => '+16085550142'], \App\Services\SellerMessage::parseContact('+1 608.555.0142'));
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
        $a = $this->listing('sofa', 'Glossy white leather sectional');
        $b = $this->listing('sofa', 'Glossy white sectional', ['score' => 8]);
        $c = $this->listing('sofa', 'Charcoal tweed sectional', ['score' => 7]);

        $page = Livewire::test(Swipe::class)->assertSee('Glossy white leather sectional')->assertSee('3 matches to go');

        $page->call('decline', $a->id)->assertSee("What didn't you like?", false)
            ->call('toggleReason', 'wrong_style')->call('toggleReason', 'too_pricey')
            ->set('note', 'Too shiny')->call('saveFeedback')
            ->assertSee('Charcoal tweed sectional');
        $this->assertSame('dismissed', $a->fresh()->status);
        $this->assertSame(['wrong_style', 'too_pricey'], ListingFeedback::first()->reasons);

        $page->call('keep', $c->id)->assertSee('Message the seller?')->call('closeContact')->assertSee('Glossy white sectional');
        $this->assertSame('interested', $c->fresh()->status);

        $page->call('decline', $b->id)->call('toggleReason', 'wrong_style')->call('saveFeedback')->assertSee('All caught up');
        $learned = PreferenceLearner::current();
        $this->assertArrayHasKey('glossy', $learned['dislikes']);
        $this->assertSame(135, $learned['price_caps']['sofa']);

        // A new glossy sofa now scores lower, and the Style page shows why.
        $sofa = $this->item('sofa');
        $base = ['title' => 'Sectional sofa', 'price' => 120, 'location' => 'Verona'];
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
        Livewire::test(ListListings::class)
            ->callTableAction('decline', $a, data: ['reasons' => ['wrong_style'], 'note' => 'Not florals']);
        $this->assertSame('dismissed', $a->fresh()->status);
        $this->assertSame('Not florals', ListingFeedback::first()->note);
    }

    public function test_swipe_page_renders(): void
    {
        $l = $this->listing('bunk-bed', 'Oak bunk', ['fit' => ['status' => 'fits', 'label' => 'Fits Bedroom #2', 'notes' => ['Fits the spot.'], 'slot' => null, 'room' => null]]);
        $l->update(['location' => 'Verona']);
        $this->get(Swipe::getUrl())->assertOk()->assertSee('Oak bunk')->assertSee('Fits Bedroom #2')
            ->assertSee('Verona')->assertSee('maps/search/?api=1&query=Verona', false)
            ->assertSee('View on Craigslist')->assertSee('href="'.$l->url.'"', false);
        $this->assertStringContainsString('/swipe', file_get_contents(resource_path('pwa/manifest.webmanifest')));
    }

    public function test_later_list_style_score_and_seller_message(): void
    {
        $bunk = $this->listing('bunk-bed', 'Solid oak Amish bunk bed', ['score' => 10, 'price' => 700,
            'body' => 'Solid oak, converts to twins. Call 608-555-0142.', 'style_score' => 7,
            'suggested_room' => 'Bedroom #2', 'fit' => ['status' => 'unknown', 'label' => 'No size listed', 'notes' => [], 'slot' => null, 'room' => null]]);

        $page = Livewire::test(Swipe::class)
            ->assertSee('For Bedroom #2')->assertSee('Style 7/10')->assertSee('Email in Gmail')
            ->call('later', $bunk->id);
        $this->assertSame('later', $bunk->fresh()->status);
        $page->assertSee('All caught up')->call('showTab', 'later')->assertSee('Solid oak Amish bunk bed')->assertSee('Not asked yet');

        $msg = app(SellerMessage::class)->for($bunk->fresh());
        $this->assertStringContainsString('Is your solid oak amish bunk bed still available?', $msg);
        $this->assertStringContainsString('a few photos', $msg);
        $this->assertStringContainsString('measurements', $msg);
        $this->assertStringContainsString('weight limit for the top bunk', $msg);
        $this->assertStringContainsString('ladder', $msg);
        $this->assertSame('+16085550142', app(SellerMessage::class)->phone($bunk));

        // Photos and sizes already in the listing are not asked for again.
        $bunk->update(['image_url' => 'https://images.test/bunk.jpg', 'body' => 'Solid oak, 80" x 42" x 65" tall.']);
        $msg = app(SellerMessage::class)->for($bunk->fresh());
        $this->assertStringNotContainsString('photos', $msg);
        $this->assertStringNotContainsString('measurements', $msg);
        $this->assertStringNotContainsString('overall height', $msg);
        $this->assertStringContainsString('weight limit for the top bunk', $msg);
        $bunk->update(['body' => 'Solid oak, converts to twins. Call 608-555-0142.', 'image_url' => null]);
        $page->assertSee('mail.google.com/mail/?view=cm', false)->assertSee('sms:+16085550142', false);

        $page->call('markAsked', $bunk->id)->assertSee('Asked');
        $this->assertNotNull($bunk->fresh()->contacted_at);
        $page->call('keep', $bunk->id);
        $this->assertSame('interested', $bunk->fresh()->status);
        $page->call('undo');
        $this->assertSame('later', $bunk->fresh()->status);
    }

    public function test_style_score(): void
    {
        $this->assertGreaterThanOrEqual(8, ListingScorer::styleScore('Black metal frame, reclaimed wood, cognac leather'));
        $this->assertSame(5, ListingScorer::styleScore('A chair'));
        $this->assertLessThanOrEqual(3, ListingScorer::styleScore('Glossy white french provincial'));
    }

    public function test_phones_land_on_swipe_after_login(): void
    {
        $iphone = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';
        $this->assertTrue(LoginResponse::isPhone($iphone));
        $this->assertFalse(LoginResponse::isPhone('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Safari/605.1.15'));

        $respond = fn (string $ua) => (new LoginResponse)->toResponse(Request::create('/login', 'POST', server: ['HTTP_USER_AGENT' => $ua]))->getTargetUrl();
        $this->assertSame(Swipe::getUrl(), $respond($iphone));
        $this->assertSame(rtrim(Filament::getUrl(), '/'), rtrim($respond('Mozilla/5.0 (Macintosh)'), '/'));
        // A deep link still wins on a phone.
        session()->put('url.intended', url('/listings'));
        $this->assertSame(url('/listings'), $respond($iphone));
    }

    public function test_photo_carousel_and_room_idea(): void
    {
        $page = '<img src="https://images.craigslist.org/00a0a_aaa111_600x450.jpg"><a href="https://images.craigslist.org/00a0a_aaa111_50x50c.jpg"></a>'
            .'<script>var imgList = [{"url":"https:\\/\\/images.craigslist.org\\/00b0b_bbb222_1200x900.jpg"},{"url":"https:\\/\\/images.craigslist.org\\/00c0c_ccc333_600x450.jpg"}]</script>';
        $pics = app(Craigslist::class)->parseImages($page);
        $this->assertSame([
            'https://images.craigslist.org/00a0a_aaa111_600x450.jpg',
            'https://images.craigslist.org/00b0b_bbb222_600x450.jpg',
            'https://images.craigslist.org/00c0c_ccc333_600x450.jpg',
        ], $pics);

        $this->listing('bunk-bed', 'Oak bunk', ['image_url' => $pics[0], 'images' => $pics,
            'suggested_room' => 'Bedroom #2', 'suggestion' => 'Use it as the full-over-full bunk.']);
        Livewire::test(Swipe::class)
            ->assertSee('1 / 3')->assertSee('00c0c_ccc333_600x450.jpg', false)
            ->assertSee('Room idea')->assertSee('href="/house#room-bedroom-2"', false)->assertSee('Use it as the full-over-full bunk.')
            ->assertSee('storage/style/kids.png', false);
    }

    public function test_upgrade_score_and_ideas(): void
    {
        $up = new UpgradeAdvisor;
        $oak = $up->advise('Solid oak dresser, dovetail drawers, some scratches, dated brass pulls', $this->item('kids-dresser'));
        $junk = $up->advise('Particle board dresser, one drawer broken', $this->item('kids-dresser'));
        $this->assertGreaterThanOrEqual(8, $oak['score']);
        $this->assertLessThanOrEqual(2, $junk['score']);
        $this->assertStringContainsString('Restor-A-Finish', $oak['ideas'][0]['idea']);
        $sofa = $up->advise('Microfiber sofa, sturdy frame', $this->item('sofa'));
        $this->assertStringContainsString('slipcover', $sofa['ideas'][0]['idea']);

        $r = (new ListingScorer)->score(['title' => 'Oak dresser', 'body' => 'Solid oak, scratches', 'price' => 80, 'location' => 'Madison'], $this->item('kids-dresser'));
        $this->assertGreaterThanOrEqual(7, $r['upgrade']['score']);
    }

    public function test_tall_fit(): void
    {
        $tall = new TallFit;
        $this->assertSame('warn', $tall->check('Cute loveseat', $this->item('sofa'))['status']);
        $this->assertSame('good', $tall->check('Deep seat sofa 90" x 40" x 34"', $this->item('sofa'))['status']);
        $this->assertSame('warn', $tall->check('Sofa 72" x 32"', $this->item('sofa'))['status']);
        $this->assertSame('warn', $tall->check('Set of 4 bar height stools', $this->item('stools'))['status']);
        $this->assertSame('good', $tall->check('Counter height stools 26" with footrest', $this->item('stools'))['status']);
        $this->assertSame('good', $tall->check('Herman Miller Aeron chair', $this->item('office'))['status']);
        $this->assertSame('warn', $tall->check('Mid back task chair', $this->item('office'))['status']);
        $this->assertSame('good', $tall->check('Bunk bed 80" x 57" x 65"', $this->item('bunk-bed'))['status']);
        $this->assertSame('warn', $tall->check('Bunk bed 80" x 57" x 78"', $this->item('bunk-bed'))['status']);

        $base = ['title' => 'Sectional sofa', 'price' => 150, 'location' => 'Madison'];
        $love = (new ListingScorer)->score($base + ['body' => 'Loveseat, leather'], $this->item('sofa'));
        $deep = (new ListingScorer)->score($base + ['body' => 'Deep seat sofa, leather'], $this->item('sofa'));
        $this->assertGreaterThan($love['score'] + 3, $deep['score']);
        $this->assertContains("may be small for 6'5\"", $love['reasons']);
    }

    public function test_installed_app_nav(): void
    {
        $this->get(Swipe::getUrl())->assertOk()->assertSee('sh-appnav', false)->assertSee('history.back()', false)->assertSee('sh-viewer', false);
    }

    public function test_sections_load_with_spa_navigation_and_animations(): void
    {
        $this->assertTrue(Filament::getPanel('admin')->hasSpaMode());
        $this->assertSame('#1d6b52', config('livewire.navigate.progress_bar_color'));
        $html = $this->get(Swipe::getUrl())->assertOk()->getContent();
        $this->assertStringContainsString('window.__shLoading', $html);
        $this->assertStringContainsString('sh-shimmer', $html);
        $this->assertStringContainsString('href="/listings" wire:navigate', $html);
        $this->assertStringContainsString('window.__shViewer', $html);
        // Loading styles sit in the head so SPA page swaps don't re-run them.
        $this->assertLessThan(strpos($html, '</head>'), strpos($html, 'window.__shLoading'));
    }

    public function test_ask_claude_on_a_card(): void
    {
        $fake = new class extends ClaudeChat
        {
            public array $calls = [];

            public function reply(array $system, array $messages): array
            {
                $this->calls[] = compact('system', 'messages');

                return ['text' => 'Yes. **79" x 42"** takes about 3/5 of the 11\'6" wall.', 'input_tokens' => 100, 'output_tokens' => 20, 'refused' => false];
            }
        };
        $this->app->instance(ClaudeChat::class, $fake);
        $bunk = $this->listing('bunk-bed', 'Crate loft bunk', ['image_url' => 'https://images.craigslist.org/00a_x_600x450.jpg', 'dimensions' => '79 x 42"']);

        config(['sparkhouse.chat.api_key' => null, 'sparkhouse.chat.auth_token' => null]);
        Livewire::test(Swipe::class)->set('question', 'Fit?')->call('ask', $bunk->id)->assertSee('ANTHROPIC_API_KEY');
        $this->assertCount(0, $fake->calls);

        config(['sparkhouse.chat.api_key' => 'sk-test']);
        Livewire::test(Swipe::class)->set('question', 'Will it fit in both kids rooms?')->call('ask', $bunk->id)
            ->assertSee('Will it fit in both kids rooms?')->assertSee('<strong>79', false)->assertSet('question', '');
        $call = $fake->calls[0];
        $this->assertStringContainsString('6\'5"', $call['system'][0]['text']);
        $this->assertStringContainsString('fractions', $call['system'][0]['text']);
        $this->assertSame('user', $call['messages'][0]['role']);
        $this->assertCount(1, $call['messages']);
        $this->assertSame('image', $call['messages'][0]['content'][0]['type']);
        $this->assertStringContainsString('Crate loft bunk', $call['messages'][0]['content'][1]['text']);
        $this->assertSame(2, $bunk->chats()->count());

        // Follow-ups carry the history; the daily cap stops runaway cost.
        config(['sparkhouse.chat.daily_limit' => 1]);
        Livewire::test(Swipe::class)->set('question', 'Weight limit?')->call('ask', $bunk->id)->assertSee("today's limit");
        $this->assertCount(1, $fake->calls);
    }
}
