<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_missing_english_page_answers_in_english(): void
    {
        $this->get('/en/no-such-page')
            ->assertNotFound()
            ->assertSee('lang="en"', false)
            ->assertSee(__('site.errors.not_found.title', [], 'en'));
    }

    public function test_a_missing_arabic_page_answers_in_arabic(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('lang="ar"', false)
            ->assertSee(__('site.errors.not_found.title', [], 'ar'));
    }

    public function test_opening_a_form_only_address_shows_the_branded_page(): void
    {
        $this->get('/track/forget')
            ->assertStatus(405)
            ->assertSee(__('site.errors.method_not_allowed.title', [], 'ar'));
    }
}
