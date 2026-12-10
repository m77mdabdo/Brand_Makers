<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The reset form must not tell a stranger which addresses have accounts.
 */
class PasswordResetPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_known_and_unknown_addresses_get_the_same_answer(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
        $knownStatus = session('status');
        $knownErrors = session('errors');

        $this->flushSession();

        $unknown = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nobody@example.org']);

        $this->assertSame($known->getStatusCode(), $unknown->getStatusCode());
        $this->assertNull($knownErrors);
        $this->assertNull(session('errors'));
        $this->assertSame($knownStatus, session('status'));
    }

    public function test_the_reset_screen_reads_in_arabic(): void
    {
        $this->app->setLocale('ar');

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('أرسل رابط تعيين كلمة المرور')
            ->assertDontSee('Email Password Reset Link');
    }
}
