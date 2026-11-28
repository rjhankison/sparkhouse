<?php

namespace Tests\Feature;

use App\Models\WishlistItem;
use App\Services\Craigslist;
use App\Services\ListingScorer;
use Database\Seeders\HomePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingScoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(HomePlanSeeder::class);
    }

    private function item(string $slug): WishlistItem
    {
        return WishlistItem::where('slug', $slug)->firstOrFail();
    }

    private function results(): array
    {
        return app(Craigslist::class)->parseResults(file_get_contents(base_path('tests/fixtures/craigslist-search.html')));
    }

    public function test_parses_craigslist_results(): void
    {
        $r = $this->results();
        $this->assertCount(3, $r);
        $this->assertSame(180, $r[0]['price']);
        $this->assertSame('Fitchburg', $r[0]['location']);
        $this->assertSame('cl-7801234567', $r[0]['external_id']);
        $this->assertSame('Kids cubby bench w/ hooks & 4 bins', $r[2]['title']);
        $this->assertSame(0, $r[2]['price']);
    }

    public function test_bunk_bed_with_adult_weight_limit_scores_high(): void
    {
        $scorer = new ListingScorer;
        $bunk = $this->results()[0];
        $good = $scorer->score($bunk + ['body' => 'Solid steel, rated 800 lbs per bunk. 80" x 57" x 65".'], $this->item('bunk-bed'));
        $weak = $scorer->score($bunk + ['body' => 'Weight limit 200 lbs.'], $this->item('bunk-bed'));

        $this->assertGreaterThanOrEqual(config('sparkhouse.alert_score'), $good['score']);
        $this->assertSame(800, $good['weight']);
        $this->assertContains('fits bedroom #2', $good['reasons']);
        $this->assertSame('fits', $good['fit']['status']);
        $this->assertLessThan($good['score'], $weak['score']);
    }

    public function test_filters_toys_and_over_budget(): void
    {
        $scorer = new ListingScorer;
        $this->assertNull($scorer->score($this->results()[1], $this->item('bunk-bed'))['score']);
        $this->assertNull($scorer->score(['price' => 900] + $this->results()[0], $this->item('bunk-bed'))['score']);
    }

    public function test_free_cubbies_alert(): void
    {
        $r = (new ListingScorer)->score($this->results()[2], $this->item('cubbies'));
        $this->assertGreaterThanOrEqual(config('sparkhouse.alert_score'), $r['score']);
        $this->assertContains('free', $r['reasons']);
    }

    public function test_quality_and_room_fit(): void
    {
        $scorer = new ListingScorer;
        $sofa = $this->item('sofa');
        $base = ['title' => 'Sectional sofa', 'price' => 250, 'location' => 'Madison'];

        $nice = $scorer->score($base + ['body' => 'Room & Board leather sofa, 84" x 36" x 33". Smoke free.'], $sofa);
        $cheap = $scorer->score($base + ['body' => 'Particle board frame, some stains. 84 x 36'], $sofa);
        $huge = $scorer->score($base + ['body' => 'Sectional 130" x 100"'], $sofa);

        $this->assertGreaterThan($cheap['score'], $nice['score']);
        $this->assertGreaterThan($huge['score'], $nice['score']);
        $this->assertStringContainsString('too big', implode(' ', $huge['reasons']));
    }

    public function test_design_book_quality_signals_count(): void
    {
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        $r = (new ListingScorer)->score(['title' => 'Sectional sofa', 'price' => 250, 'location' => 'Madison',
            'body' => '8-way hand-tied springs, kiln-dried hardwood frame'], $this->item('sofa'));
        $this->assertStringContainsString('8-way hand-tied springs', implode(' ', $r['reasons']));
    }

    public function test_office_and_sofa_filter_out_live_noise(): void
    {
        $s = new ListingScorer;
        $row = fn ($t) => ['title' => $t, 'price' => 100, 'location' => 'Middleton'];
        $this->assertNull($s->score($row('FitDesk exercise bike desk'), $this->item('office'))['score']);
        $this->assertNull($s->score($row('Antique dresser and makeup desk set'), $this->item('office'))['score']);
        $this->assertNull($s->score($row('Glass desk protector'), $this->item('office'))['score']);
        $this->assertNotNull($s->score($row('Herman Miller Mirra office chair'), $this->item('office'))['score']);
        $this->assertNull($s->score($row('Glider patio sofa'), $this->item('sofa'))['score']);
    }

    public function test_smoke_free_is_not_a_warning(): void
    {
        $this->artisan('sparkhouse:import-design')->assertSuccessful();
        $r = (new ListingScorer)->score(['title' => 'Oak dresser', 'price' => 80, 'location' => 'Madison', 'body' => 'From a smoke-free, pet free home.'], $this->item('kids-dresser'));
        $this->assertStringNotContainsString('watch out', implode(' ', $r['reasons']));
        $r = (new ListingScorer)->score(['title' => 'Oak dresser', 'price' => 80, 'location' => 'Madison', 'body' => 'Some smoke smell.'], $this->item('kids-dresser'));
        $this->assertStringContainsString('watch out', implode(' ', $r['reasons']));
    }

    public function test_style_fit_counts(): void
    {
        $s = new ListingScorer;
        $base = ['title' => 'Dresser', 'price' => 80, 'location' => 'Madison'];
        $fit = $s->score($base + ['body' => 'Walnut dresser with matte black metal pulls'], $this->item('kids-dresser'));
        $plain = $s->score($base + ['body' => 'Six drawer dresser'], $this->item('kids-dresser'));
        $clash = $s->score($base + ['body' => 'Shabby chic pastel pink dresser'], $this->item('kids-dresser'));
        $this->assertGreaterThan($plain['score'], $fit['score']);
        $this->assertLessThan($plain['score'], $clash['score']);
        $this->assertStringContainsString('fits the style', implode(' ', $fit['reasons']));
        $this->assertStringContainsString('style clash', implode(' ', $clash['reasons']));
    }

    public function test_excludes_match_whole_words_only(): void
    {
        $r = (new ListingScorer)->score(['title' => 'Solid oak Amish-made bunk bed', 'price' => 700, 'location' => 'Madison',
            'body' => 'Dedicated kids room, great location. Converts to two twins.'], $this->item('bunk-bed'));
        $this->assertNotNull($r['score'], implode('; ', $r['reasons']));
        $this->assertNull((new ListingScorer)->score(['title' => 'Cat bunk bed for two cats', 'price' => 40, 'location' => 'Madison'], $this->item('bunk-bed'))['score']);
    }

    public function test_dimension_and_weight_parsing(): void
    {
        $this->assertSame([84, 36, 30], ListingScorer::dimensions('Measures 84"W x 36"D x 30"H'));
        $this->assertSame([84], ListingScorer::dimensions('about 7 ft long'));
        $this->assertSame([250, 400], ListingScorer::weightLimits('holds 250lb top, 400 pounds bottom'));
    }
}
