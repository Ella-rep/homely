<?php

namespace App\Tests\Service;

use App\Entity\Foyer;
use App\Entity\User;
use App\Exception\LastAdminException;
use App\Repository\FoyerRepository;
use App\Repository\UserRepository;
use App\Service\AccountDeleter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class AccountDeleterTest extends TestCase
{
    /** @var list<object> */
    private array $removed = [];

    public function testOwnerWithMembersTransfersToOldestAccount(): void
    {
        $owner = $this->user('2026-01-01');
        $recent = $this->user('2026-06-01');
        $oldest = $this->user('2026-02-01');
        $foyer = $this->foyer($owner, [$owner, $recent, $oldest]);

        $this->deleter()->delete($owner);

        self::assertSame($oldest, $foyer->getOwner());
        self::assertSame([$owner], $this->removed);
    }

    public function testSoleMemberFoyerIsRemoved(): void
    {
        $owner = $this->user('2026-01-01');
        $foyer = $this->foyer($owner, [$owner]);

        $this->deleter()->delete($owner);

        self::assertSame([$foyer, $owner], $this->removed);
    }

    public function testLastAdminCannotBeDeleted(): void
    {
        $admin = $this->user('2026-01-01')->setRoles(['ROLE_ADMIN']);

        $this->expectException(LastAdminException::class);
        try {
            $this->deleter()->delete($admin);
        } finally {
            self::assertSame([], $this->removed);
        }
    }

    private function user(string $createdAt): User
    {
        $user = new User();
        (new \ReflectionProperty(User::class, 'createdAt'))->setValue($user, new \DateTimeImmutable($createdAt));

        return $user;
    }

    private function foyer(User $owner, array $members): Foyer
    {
        $foyer = (new Foyer())->setOwner($owner);
        foreach ($members as $member) {
            $member->addFoyer($foyer);
            $foyer->getUsers()->add($member);
        }

        return $foyer;
    }

    private function deleter(): AccountDeleter
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('remove')->willReturnCallback(function (object $entity): void {
            $this->removed[] = $entity;
        });
        $users = $this->createMock(UserRepository::class);
        $users->method('countAdmins')->willReturn(1);
        $foyers = $this->createMock(FoyerRepository::class);
        $foyers->method('findBy')->willReturn([]);

        return new AccountDeleter($entityManager, $users, $foyers);
    }
}
