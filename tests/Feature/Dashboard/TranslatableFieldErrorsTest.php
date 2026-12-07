<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * A bilingual field must show its own error under the box that failed.
 *
 * The component once escaped the quotes inside its <x-input-error> call,
 * which Blade cannot parse: the tag was printed to the page as raw HTML,
 * Alpine then tried to evaluate its ":messages" attribute and threw, and
 * the admin never learned which box was wrong.
 */
class TranslatableFieldErrorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_error_on_the_arabic_box_renders_under_it(): void
    {
        $errors = (new ViewErrorBag)->put('default', new MessageBag([
            'question.ar' => ['خطأ تجريبي في السؤال'],
        ]));

        $html = $this->actingAs(User::factory()->admin()->create())
            ->withSession(['errors' => $errors])
            ->get(route('dashboard.faqs.create'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('<x-input-error', $html);
        $this->assertMatchesRegularExpression('/id="question_ar".*?<li>خطأ تجريبي في السؤال<\/li>/s', $html);
    }

    public function test_settings_and_booking_hours_render_their_error_components(): void
    {
        $admin = User::factory()->admin()->create();
        $errors = (new ViewErrorBag)->put('default', new MessageBag([
            'days.1.opens_at' => ['وقت فتح غير صحيح'],
        ]));

        foreach (['dashboard.settings.edit', 'dashboard.booking-availability.edit'] as $route) {
            $html = $this->actingAs($admin)->withSession(['errors' => $errors])->get(route($route))->assertOk()->getContent();

            $this->assertStringNotContainsString('<x-input-error', $html, $route);
        }
    }
}
