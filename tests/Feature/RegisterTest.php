<?php

namespace RLuders\JWTAuth\Tests\Feature;

use Winter\Storm\Support\Facades\Mail;
use RLuders\JWTAuth\Models\Settings;
use RLuders\JWTAuth\Tests\TestCase;
use Winter\User\Models\Settings as WinterUserSettings;

class RegisterTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function tearDown(): void
    {
        // Settings models keep their instances in a static cache that outlives
        // the test's in-memory database; drop the ones these tests saved so the
        // next test's setUp reads fresh defaults.
        Settings::clearInternalCache();

        parent::tearDown();
    }

    public function testRegistersAUserAndReturns201(): void
    {
        $this->postJson('/api/auth/register', [
            'name'                  => 'New User',
            'email'                 => 'newuser@example.com',
            'password'              => 'Password1!',
            'password_confirmation' => 'Password1!',
        ])
        ->assertStatus(201);
    }

    public function testDoesNotReturnATokenWhenAutologinIsDisabled(): void
    {
        WinterUserSettings::set('activate_mode', WinterUserSettings::ACTIVATE_AUTO);
        Settings::set('register_autologin', false);

        $response = $this->postJson('/api/auth/register', $this->registration());

        $response->assertStatus(201);
        $this->assertSame([], $response->json());
    }

    public function testReturnsATokenWhenAutologinIsEnabledAndActivationIsAutomatic(): void
    {
        WinterUserSettings::set('activate_mode', WinterUserSettings::ACTIVATE_AUTO);
        Settings::set('register_autologin', true);

        $response = $this->postJson('/api/auth/register', $this->registration())
            ->assertStatus(201)
            ->assertJsonStructure(['token', 'user'])
            ->assertJsonPath('user.email', 'newuser@example.com');

        $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer ' . $response->json('token'),
        ])
        ->assertStatus(200)
        ->assertJsonPath('user.email', 'newuser@example.com');
    }

    public function testDoesNotReturnATokenWhenActivationIsByEmail(): void
    {
        WinterUserSettings::set('activate_mode', WinterUserSettings::ACTIVATE_USER);
        Settings::set('register_autologin', true);

        $response = $this->postJson('/api/auth/register', $this->registration());

        $response->assertStatus(201);
        $this->assertSame([], $response->json());
    }

    public function testDoesNotReturnATokenWhenActivationIsManual(): void
    {
        WinterUserSettings::set('activate_mode', WinterUserSettings::ACTIVATE_ADMIN);
        Settings::set('register_autologin', true);

        $response = $this->postJson('/api/auth/register', $this->registration());

        $response->assertStatus(201);
        $this->assertSame([], $response->json());
    }

    private function registration(): array
    {
        return [
            'name'                  => 'New User',
            'email'                 => 'newuser@example.com',
            'password'              => 'Password1!',
            'password_confirmation' => 'Password1!',
        ];
    }

    public function testReturns422WhenEmailIsMissing(): void
    {
        $this->postJson('/api/auth/register', ['password' => 'Password1!'])
            ->assertStatus(422)
            ->assertJsonStructure(['errors']);
    }

    public function testReturns422WhenEmailIsAlreadyTaken(): void
    {
        $this->createUser(['email' => 'taken@example.com']);

        $this->postJson('/api/auth/register', [
            'name'     => 'Another',
            'email'    => 'taken@example.com',
            'password' => 'Password1!',
        ])
        ->assertStatus(422)
        ->assertJsonStructure(['errors']);
    }

    public function testReturns422WhenPasswordIsMissing(): void
    {
        $this->postJson('/api/auth/register', ['email' => 'x@example.com'])
            ->assertStatus(422)
            ->assertJsonStructure(['errors']);
    }
}
