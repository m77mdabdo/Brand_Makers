<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every action a public form records in a visitor's journey must have a
 * label in both dashboard languages, or the timeline prints the raw code
 * ("booking_submitted") to the sales team.
 */
class JourneyLabelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_recorded_conversion_has_a_label_in_both_languages(): void
    {
        $labels = [];

        foreach (glob(app_path('Http/Controllers/Public/*.php')) as $file) {
            preg_match_all("/recordConversion\\(\\\$request, '([a-z_]+)'/", file_get_contents($file), $found);
            $labels = [...$labels, ...$found[1]];
        }

        $this->assertNotEmpty($labels);

        foreach (array_unique($labels) as $label) {
            foreach (['ar', 'en'] as $locale) {
                $this->assertTrue(
                    trans()->hasForLocale("dashboard.visitor_sessions.labels.{$label}", $locale),
                    "No {$locale} label for journey action '{$label}'"
                );
            }
        }
    }

    public function test_each_dashboard_screen_names_itself_in_the_browser_tab(): void
    {
        $admin = User::factory()->admin()->create();
        app()->setLocale('ar');

        $this->actingAs($admin)->get(route('dashboard.leads.index'))
            ->assertSee('<title>'.__('dashboard.resources.leads').' — ', false);
        $this->actingAs($admin)->get(route('dashboard.orders.index'))
            ->assertSee('<title>'.__('dashboard.resources.orders').' — ', false);
    }
}
