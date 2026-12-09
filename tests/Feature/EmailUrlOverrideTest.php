<?php

namespace RLuders\JWTAuth\Tests\Feature;

use Config;
use RLuders\JWTAuth\Models\Settings;
use RLuders\JWTAuth\Tests\TestCase;
use System\Behaviors\SettingsModel;
use Winter\Storm\Support\Facades\Mail;
use Winter\User\Models\Settings as WinterUserSettings;

/**
 * The activation and password reset URLs come from the plugin config
 * (JWTAUTH_ACTIVATION_URL / JWTAUTH_RESET_PASSWORD_URL) when set, and from
 * the backend settings otherwise.
 */
class EmailUrlOverrideTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        // Assign on the cached instances instead of calling Settings::set():
        // set() saves the record and then strips the field values from the
        // cached instance attributes, which other tests read.
        $settings = Settings::instance();
        $settings->activation_url = 'https://settings.example.com/activate/{code}';
        $settings->reset_password_url = 'https://settings.example.com/reset/{code}';
        WinterUserSettings::instance()->activate_mode = WinterUserSettings::ACTIVATE_USER;
    }

    public function tearDown(): void
    {
        SettingsModel::clearInternalCache();
        parent::tearDown();
    }

    public function testActivationUrlComesFromSettingsWhenConfigIsEmpty(): void
    {
        Config::set('rluders.jwtauth::activation_url', null);

        $this->register('settings@example.com');

        $this->assertMailLink('winter.user::mail.activate', 'https://settings.example.com/activate/');
    }

    public function testActivationUrlFromConfigOverridesSettings(): void
    {
        Config::set('rluders.jwtauth::activation_url', 'http://localhost:8080/account-activation?code={code}');

        $this->register('config@example.com');

        $this->assertMailLink('winter.user::mail.activate', 'http://localhost:8080/account-activation?code=');
    }

    public function testResetPasswordUrlComesFromSettingsWhenConfigIsEmpty(): void
    {
        Config::set('rluders.jwtauth::reset_password_url', '');
        $this->createUser(['email' => 'forgot@example.com']);

        $this->postJson('/api/auth/forgot-password', ['email' => 'forgot@example.com'])
            ->assertStatus(200);

        $this->assertMailLink('winter.user::mail.restore', 'https://settings.example.com/reset/');
    }

    public function testResetPasswordUrlFromConfigOverridesSettings(): void
    {
        Config::set('rluders.jwtauth::reset_password_url', 'http://localhost:8080/reset?code={code}');
        $this->createUser(['email' => 'forgot@example.com']);

        $this->postJson('/api/auth/forgot-password', ['email' => 'forgot@example.com'])
            ->assertStatus(200);

        $this->assertMailLink('winter.user::mail.restore', 'http://localhost:8080/reset?code=');
    }

    public function testConfigOverrideDoesNotChangeStoredSettings(): void
    {
        Config::set('rluders.jwtauth::activation_url', 'http://localhost:8080/account-activation?code={code}');

        $this->register('stored@example.com');

        $this->assertSame(
            'https://settings.example.com/activate/{code}',
            Settings::get('activation_url')
        );
    }

    private function register(string $email): void
    {
        $this->postJson('/api/auth/register', [
            'name'                  => 'New User',
            'email'                 => $email,
            'password'              => 'Password1!',
            'password_confirmation' => 'Password1!',
        ])->assertStatus(201);
    }

    private function assertMailLink(string $view, string $expectedPrefix): void
    {
        Mail::assertSent($view, function ($mail) use ($expectedPrefix) {
            $link = $mail->viewData['link'] ?? '';
            $code = $mail->viewData['code'] ?? '';

            return $code !== '' && $link === $expectedPrefix . $code;
        });
    }
}
