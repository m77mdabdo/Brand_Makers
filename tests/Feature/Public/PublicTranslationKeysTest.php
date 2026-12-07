<?php

namespace Tests\Feature\Public;

use App\Models\Article;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * No public page may print a raw translation key.
 *
 * `__()` returns the key itself when it is missing, so a typo or a missing
 * entry ships silently as "site.booking.cta" on a button. This renders
 * every public page in both locales and looks for the pattern in the
 * visible text and in the meta description.
 */
class PublicTranslationKeysTest extends TestCase
{
    use RefreshDatabase;

    private const RAW_KEY = '/(?<![\w.\/-])(?:site|validation|auth|passwords|pagination|dashboard)\.[a-z_]+(?:\.[a-z_0-9]+)*(?![\w\/-])/';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pages(): array
    {
        return [
            'home' => ['home'],
            'services' => ['services.index'],
            'packages' => ['packages.index'],
            'estimator' => ['estimator'],
            'booking' => ['booking'],
            'tracker' => ['orders.track'],
            'countries' => ['countries.index'],
            'faqs' => ['faqs.index'],
            'articles' => ['articles.index'],
            'contact' => ['contact'],
            'about' => ['pages.about'],
            'activities' => ['pages.activities'],
            'why saudi' => ['pages.why-saudi'],
            'our process' => ['pages.our-process'],
            'privacy' => ['pages.privacy-policy'],
            'terms' => ['pages.terms-and-conditions'],
        ];
    }

    #[DataProvider('pages')]
    public function test_the_arabic_page_prints_no_raw_key(string $route): void
    {
        $this->assertNoRawKeys(route($route));
    }

    #[DataProvider('pages')]
    public function test_the_english_page_prints_no_raw_key(string $route): void
    {
        $this->assertNoRawKeys(route($route.'.en'));
    }

    public function test_service_and_article_pages_print_no_raw_key(): void
    {
        foreach (Service::query()->where('is_active', true)->get() as $service) {
            $this->assertNoRawKeys(route('services.show', $service));
            $this->assertNoRawKeys(route('services.show.en', $service));
        }

        foreach (Article::query()->live()->get() as $article) {
            $this->assertNoRawKeys(route('articles.show', $article));
            $this->assertNoRawKeys(route('articles.show.en', $article));
        }
    }

    public function test_the_closing_call_to_action_books_a_consultation(): void
    {
        $this->get(route('pages.about'))
            ->assertOk()
            ->assertSee('href="'.route('booking').'"', false)
            ->assertSee(__('site.booking.cta'));
    }

    private function assertNoRawKeys(string $url): void
    {
        $html = $this->get($url)->assertOk()->getContent();

        $visible = preg_replace('/<(script|style|svg)\b.*?<\/\1>/s', ' ', $html);
        preg_match_all('/<meta[^>]+content="([^"]*)"/', $html, $meta);
        $text = strip_tags($visible).' '.implode(' ', $meta[1]);

        preg_match_all(self::RAW_KEY, $text, $found);

        $this->assertSame([], array_values(array_unique($found[0])), "Raw translation keys on {$url}");
    }
}
