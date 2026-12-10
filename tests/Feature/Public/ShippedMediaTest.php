<?php

namespace Tests\Feature\Public;

use App\Models\Article;
use App\Models\Page;
use App\Models\Service;
use App\Support\ShippedImages;
use Database\Seeders\ArticleSeeder;
use Database\Seeders\PageContentSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ShippedMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        ShippedImages::flush();
        parent::tearDown();
    }

    public function test_every_manifest_entry_points_at_files_that_exist(): void
    {
        $manifest = json_decode(file_get_contents(public_path('images/manifest.json')), true);

        $this->assertNotEmpty($manifest);

        foreach ($manifest as $key => $entry) {
            $this->assertGreaterThan(0, $entry['width'], $key);
            $this->assertGreaterThan(0, $entry['height'], $key);

            foreach ($entry['widths'] as $width) {
                $this->assertFileExists(public_path("images/{$key}-{$width}.webp"), "{$key} @ {$width}");
            }
        }
    }

    public function test_every_shipped_image_has_alt_text_in_both_languages(): void
    {
        $keys = array_keys(json_decode(file_get_contents(public_path('images/manifest.json')), true));

        foreach (['ar', 'en'] as $locale) {
            app()->setLocale($locale);

            foreach ($keys as $key) {
                $alt = __('site.media.'.$key);
                $this->assertNotSame('site.media.'.$key, $alt, "{$locale}: {$key}");
                $this->assertNotSame('', trim($alt), "{$locale}: {$key}");
            }
        }
    }

    public function test_every_seeded_service_article_and_page_has_a_photo(): void
    {
        $this->seed([ServiceSeeder::class, ArticleSeeder::class, PageContentSeeder::class]);

        Service::all()->each(fn ($s) => $this->assertTrue(ShippedImages::has('services/'.$s->slug), "service {$s->slug}"));
        Article::all()->each(fn ($a) => $this->assertTrue(ShippedImages::has('articles/'.$a->slug), "article {$a->slug}"));

        // Legal pages stay text-only on purpose.
        Page::whereNotIn('slug', ['privacy-policy', 'terms-and-conditions'])->get()
            ->each(fn ($p) => $this->assertTrue(ShippedImages::has('pages/'.$p->slug), "page {$p->slug}"));
    }

    public function test_the_picture_component_renders_a_sized_responsive_image(): void
    {
        $html = Blade::render('<x-picture key="home/saudi-growth" alt="Riyadh" sizes="100vw" />');

        $this->assertStringContainsString('srcset="', $html);
        $this->assertStringContainsString('home/saudi-growth-480.webp 480w', $html);
        $this->assertStringContainsString('width="1600"', $html);
        $this->assertStringContainsString('height="2000"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringContainsString('alt="Riyadh"', $html);
    }

    public function test_an_eager_picture_is_fetched_with_priority(): void
    {
        $html = Blade::render('<x-picture key="pages/about" alt="" :eager="true" />');

        $this->assertStringNotContainsString('loading="lazy"', $html);
        $this->assertStringContainsString('fetchpriority="high"', $html);
    }

    public function test_an_unknown_key_renders_nothing(): void
    {
        $this->assertSame('', trim(Blade::render('<x-picture key="nope/missing" alt="x" />')));
    }

    public function test_the_home_page_shows_the_photos_and_a_pausable_video(): void
    {
        $this->seed([ServiceSeeder::class, ArticleSeeder::class, PageContentSeeder::class]);

        $this->get('/')
            ->assertOk()
            ->assertSee('images/home/saudi-growth-480.webp', false)
            ->assertSee('videos/consultation-720.mp4', false)
            ->assertSee('preload="none"', false)
            ->assertSee(__('site.video.play'));
    }

    public function test_the_shipped_video_files_exist(): void
    {
        foreach (['consultation-720.mp4', 'consultation-480.mp4', 'consultation-poster.webp'] as $file) {
            $this->assertFileExists(public_path('videos/'.$file));
        }
    }

    public function test_the_home_hero_plays_the_kingdom_film_politely(): void
    {
        foreach (['kingdom-1080.mp4', 'kingdom-720.mp4', 'kingdom-portrait.mp4', 'kingdom-poster.webp', 'kingdom-portrait-poster.webp'] as $file) {
            $this->assertFileExists(public_path('videos/hero/'.$file));
        }

        $html = $this->get('/')->assertOk()->getContent();
        $hero = substr($html, strpos($html, 'data-hero'), 9000);

        // Three encodings, chosen by the screen.
        $this->assertStringContainsString('kingdom-portrait.mp4" type="video/mp4" media="(max-aspect-ratio: 4/5)"', $hero);
        $this->assertStringContainsString('kingdom-1080.mp4" type="video/mp4" media="(min-width: 1280px)"', $hero);
        // Nothing downloads or autoplays on its own: JS starts it, and not under reduced motion.
        $this->assertStringContainsString('preload="none"', $hero);
        $this->assertStringNotContainsString(' autoplay', $hero);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $hero);
        // A real poster paints first, and there is a pause control.
        $this->assertStringContainsString('kingdom-poster.webp', $hero);
        $this->assertStringContainsString(__('site.video.pause'), $hero);
        // The place names follow the scenes, and the backdrop is described once.
        $this->assertStringContainsString(__('site.hero.film.places.alula'), $hero);
        $this->assertStringContainsString(__('site.hero.film.label'), $hero);
    }

    public function test_the_hero_film_place_names_exist_in_both_languages(): void
    {
        foreach (['ar', 'en'] as $locale) {
            app()->setLocale($locale);

            foreach (['heritage', 'alula', 'edge', 'jeddah', 'riyadh'] as $place) {
                $this->assertNotSame('site.hero.film.places.'.$place, __('site.hero.film.places.'.$place), "{$locale}: {$place}");
            }
        }
    }
}
