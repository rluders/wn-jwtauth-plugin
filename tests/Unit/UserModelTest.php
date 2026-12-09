<?php

namespace RLuders\JWTAuth\Tests\Unit;

use RLuders\JWTAuth\Tests\TestCase;
use RLuders\JWTAuth\Models\User;
use Illuminate\Support\Facades\Event;

class UserModelTest extends TestCase
{
    public function testGetJWTIdentifierReturnsTheModelPrimaryKey(): void
    {
        $user = new User();
        $user->id = 42;

        $this->assertSame(42, $user->getJWTIdentifier());
    }

    public function testGetJWTCustomClaimsReturnsEmptyArrayByDefault(): void
    {
        Event::fake();

        $user   = new User();
        $claims = $user->getJWTCustomClaims();

        $this->assertIsArray($claims);
        $this->assertEmpty($claims);
    }

    public function testGetJWTCustomClaimsDispatchesTheCustomClaimsEvent(): void
    {
        Event::fake();

        $user = new User();
        $user->getJWTCustomClaims();

        Event::assertDispatched('rluders.jwtauth.customClaims');
    }

    public function testListenersCanAddCustomClaimsViaTheEvent(): void
    {
        Event::listen('rluders.jwtauth.customClaims', function (&$claims, $user) {
            $claims['role'] = 'admin';
        });

        $user   = new User();
        $claims = $user->getJWTCustomClaims();

        $this->assertArrayHasKey('role', $claims);
        $this->assertSame('admin', $claims['role']);
    }

    public function testToJWTResponseArrayReturnsTheModelAttributesByDefault(): void
    {
        $user = new User();
        $user->id    = 7;
        $user->email = 'array@example.com';

        $data = $user->toJWTResponseArray();

        $this->assertSame(7, $data['id']);
        $this->assertSame('array@example.com', $data['email']);
    }

    public function testToJWTResponseArrayDispatchesTheUserResponseEvent(): void
    {
        Event::fake();

        (new User())->toJWTResponseArray();

        Event::assertDispatched('rluders.jwtauth.userResponse');
    }

    public function testListenersCanExtendTheUserResponseViaTheEvent(): void
    {
        Event::listen('rluders.jwtauth.userResponse', function (&$data, $user) {
            $data['permissions'] = ['posts.edit'];
            $data['display_name'] = strtoupper($user->name);
            unset($data['email']);
        });

        $user = new User();
        $user->name  = 'Jane';
        $user->email = 'jane@example.com';

        $data = $user->toJWTResponseArray();

        $this->assertSame(['posts.edit'], $data['permissions']);
        $this->assertSame('JANE', $data['display_name']);
        $this->assertArrayNotHasKey('email', $data);
    }
}
