<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Framework messages (validation, auth, passwords, pagination) must exist
 * in Arabic. `__()` falls back to the raw key when a file is missing, so a
 * visitor on the Arabic site would read "validation.required" under a
 * field instead of a sentence.
 */
class ArabicMessagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('');
        $this->app->setLocale('ar');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function frameworkFiles(): array
    {
        return [
            'validation' => ['validation'],
            'auth' => ['auth'],
            'passwords' => ['passwords'],
            'pagination' => ['pagination'],
        ];
    }

    #[DataProvider('frameworkFiles')]
    public function test_every_framework_key_has_an_arabic_translation(string $file): void
    {
        $english = require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$file}.php");
        $path = lang_path("ar/{$file}.php");

        $this->assertFileExists($path);
        $arabic = require $path;

        foreach (array_keys($this->flatten($english)) as $key) {
            if (str_starts_with($key, 'custom.') || str_starts_with($key, 'attributes')) {
                continue;
            }

            $this->assertArrayHasKey($key, $this->flatten($arabic), "lang/ar/{$file}.php is missing '{$key}'");
        }
    }

    public function test_the_arabic_contact_form_shows_sentences_not_keys(): void
    {
        $this->post(route('contact.store'), [])->assertSessionHasErrors(['full_name', 'email', 'message', 'consent_given']);

        foreach (session('errors')->all() as $message) {
            $this->assertStringNotContainsString('validation.', $message);
        }
    }

    public function test_a_failed_login_shows_an_arabic_sentence(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);

        $this->assertStringNotContainsString('auth.', session('errors')->first('email'));
    }

    public function test_bilingual_dashboard_fields_are_named_in_words_not_keys(): void
    {
        $fields = collect(File::allFiles(app_path('Http/Requests')))
            ->flatMap(fn ($file) => preg_match_all("/'([a-z_]+)\\.(?:ar|en)'/", $file->getContents(), $m) ? $m[1] : [])
            ->unique();

        $this->assertNotEmpty($fields);

        foreach (['ar', 'en'] as $locale) {
            app()->setLocale($locale);

            foreach ($fields as $field) {
                foreach (['ar', 'en'] as $suffix) {
                    $message = validator([], ["{$field}.{$suffix}" => 'required'])->errors()->first();
                    $this->assertStringNotContainsString("{$field}.{$suffix}", $message, "{$locale}: {$field}.{$suffix}");
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $array
     * @return array<string, mixed>
     */
    private function flatten(array $array, string $prefix = ''): array
    {
        $out = [];

        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $out += $this->flatten($value, $prefix.$key.'.');
            } else {
                $out[$prefix.$key] = $value;
            }
        }

        return $out;
    }
}
