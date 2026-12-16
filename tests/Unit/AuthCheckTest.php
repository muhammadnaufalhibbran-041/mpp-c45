<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AuthCheckTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testIsAuthenticatedRequiresCompleteSession(): void
    {
        $this->assertFalse(isAuthenticated());

        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'admin';
        $_SESSION['role'] = 'admin';

        $this->assertTrue(isAuthenticated());
    }

    public function testIsAuthenticatedRejectsInvalidRole(): void
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'admin';
        $_SESSION['role'] = 'superadmin';

        $this->assertFalse(isAuthenticated());
    }

    public function testRoleIsAllowedForAdminOnlyRoutes(): void
    {
        $this->assertTrue(roleIsAllowed('admin', ['admin']));
        $this->assertFalse(roleIsAllowed('user', ['admin']));
        $this->assertTrue(roleIsAllowed('user', ['admin', 'user']));
    }

    public function testCurrentUserReturnsNullWhenGuest(): void
    {
        $this->assertNull(currentUser());
    }

    public function testCurrentUserReturnsSnapshotWhenLoggedIn(): void
    {
        $_SESSION['user_id'] = 2;
        $_SESSION['username'] = 'user';
        $_SESSION['nama_lengkap'] = 'Pemohon Tenan';
        $_SESSION['role'] = 'user';

        $user = currentUser();

        $this->assertNotNull($user);
        $this->assertSame(2, $user['id']);
        $this->assertSame('user', $user['username']);
        $this->assertSame('Pemohon Tenan', $user['nama_lengkap']);
        $this->assertSame('user', $user['role']);
    }
}
