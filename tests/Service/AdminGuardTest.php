<?php

namespace App\Tests\Service;

use App\Entity\User;
use App\Service\AdminGuard;
use PHPUnit\Framework\TestCase;

final class AdminGuardTest extends TestCase
{
    public function testSelfActionIsDenied(): void
    {
        $me = new User();

        self::assertNotNull((new AdminGuard())->denialReason($me, $me, 5));
    }

    public function testLastAdminCannotBeDemoted(): void
    {
        $target = (new User())->setRoles(['ROLE_ADMIN']);

        self::assertNotNull((new AdminGuard())->denialReason(new User(), $target, 1));
    }

    public function testOtherUserIsAllowed(): void
    {
        self::assertNull((new AdminGuard())->denialReason(new User(), new User(), 1));
    }
}
