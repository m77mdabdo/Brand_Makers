<?php

namespace Tests\Feature\Public;

use App\Models\Package;
use App\Models\PageSection;
use App\Models\Service;
use App\Support\SectionLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every content card on the home page leads somewhere about its subject,
 * and the section it lands on offers a next step that resolves.
 */
class ClickableCardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_the_value_cards_open_the_pages_that_back_them_up(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        foreach (['/services"', '/why-saudi#foreign-ownership"', '/packages"', '/services/post-formation-services"'] as $href) {
            $this->assertStringContainsString($href, $html);
        }
    }

    public function test_every_activity_and_reason_card_opens_its_own_section(): void
    {
        $html = $this->get('/')->getContent();
        $sections = PageSection::query()->active()->whereHas('page', fn ($q) => $q->whereIn('slug', ['activities', 'why-invest-saudi-arabia']))->with('page')->get();

        $this->assertNotEmpty($sections);

        foreach ($sections as $section) {
            $path = $section->page->slug === 'activities' ? '/activities#' : '/why-saudi#';
            $this->assertStringContainsString($path.$section->key.'"', $html, $section->key);
        }
    }

    public function test_the_landing_sections_are_addressable_and_offer_working_next_steps(): void
    {
        foreach (['/activities', '/why-saudi', '/en/activities', '/en/why-saudi'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();

            foreach (PageSection::query()->active()->pluck('key') as $key) {
                if (str_contains($html, 'id="'.$key.'"')) {
                    foreach (SectionLinks::for($key) as $link) {
                        $this->assertStringContainsString('href="'.$link['url'].'"', $html, "{$page}#{$key}");
                        $this->get(parse_url($link['url'], PHP_URL_PATH))->assertOk();
                    }
                }
            }

            $this->assertMatchesRegularExpression('/<li id="[a-z0-9-]+" class="card/', $html);
        }
    }

    public function test_a_switched_off_service_is_left_out_rather_than_linked(): void
    {
        Service::where('slug', 'commercial-registration')->update(['is_active' => false]);

        $urls = array_column(SectionLinks::for('commercial'), 'url');

        $this->assertNotContains(lroute('services.show', 'commercial-registration'), $urls);
        $this->assertNotEmpty($urls, 'The card still offers a next step.');
    }

    public function test_a_package_card_preselects_its_package_in_the_enquiry_form(): void
    {
        $package = Package::query()->active()->ordered()->skip(1)->firstOrFail();

        $this->get('/')->assertSee('/packages?package='.$package->id.'#package-enquiry', false);

        $this->get('/packages?package='.$package->id)
            ->assertOk()
            ->assertSee('x-data="{ selected: \''.$package->id.'\' }"', false);
    }

    public function test_the_tracker_illustration_opens_the_tracking_page(): void
    {
        $html = $this->get('/')->getContent();
        $tracker = substr($html, strpos($html, 'id="tracker"'));

        $this->assertMatchesRegularExpression('#<a href="[^"]*/track"[^>]*>\s*<figure#', $tracker);
    }
}
