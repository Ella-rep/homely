<?php

namespace App\Tests\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\PasswordReset;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class PasswordResetTest extends TestCase
{
    /** @var list<string> */
    private array $sent = [];

    public function testKnownEmailSendsLinkOnDefaultUri(): void
    {
        $user = (new User())->setEmail('a@b.fr');

        self::assertTrue($this->service($user)->request('a@b.fr'));

        self::assertCount(1, $this->sent);
        self::assertSame(1, preg_match('#https://homely\.test/mot-de-passe/([a-f0-9]{64})#', $this->sent[0], $m));
        self::assertSame(hash('sha256', $m[1]), $user->getResetTokenHash());
    }

    public function testUnknownEmailSendsNothing(): void
    {
        self::assertFalse($this->service(null)->request('x@b.fr'));
        self::assertSame([], $this->sent);
    }

    public function testSecondRequestWithinTwoMinutesSendsNothing(): void
    {
        $service = $this->service((new User())->setEmail('a@b.fr'));
        $service->request('a@b.fr');
        $service->request('a@b.fr');

        self::assertCount(1, $this->sent);
    }

    public function testExpiredTokenIsRejected(): void
    {
        $user = (new User())->setResetToken(hash('sha256', 't'), new \DateTimeImmutable('-1 second'));

        self::assertNull($this->service($user)->findValid('t'));
    }

    public function testResetClearsToken(): void
    {
        $user = (new User())->setResetToken('hash', new \DateTimeImmutable('+10 minutes'));

        $this->service($user)->reset($user, 'nouveau-mdp');

        self::assertNull($user->getResetTokenHash());
        self::assertNull($user->getResetTokenExpiresAt());
    }

    public function testMailerFailureIsSwallowedAndAllowsRetry(): void
    {
        $user = (new User())->setEmail('a@b.fr');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error');

        self::assertFalse($this->service($user, true, $logger)->request('a@b.fr'));
        self::assertNull($user->getResetTokenHash());
    }

    private function service(?User $user, bool $fails = false, ?LoggerInterface $logger = null): PasswordReset
    {
        $users = $this->createMock(UserRepository::class);
        $users->method('findOneByEmail')->willReturn($user);
        $users->method('findOneBy')->willReturn($user);
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->method('send')->willReturnCallback(function ($email) use ($fails): void {
            if ($fails) {
                throw new TransportException('SMTP indisponible');
            }
            $this->sent[] = $email->getTextBody();
        });

        return new PasswordReset(
            $users,
            $this->createMock(EntityManagerInterface::class),
            $mailer,
            $logger ?? $this->createMock(LoggerInterface::class),
            $this->createMock(UserPasswordHasherInterface::class),
            'https://homely.test',
            'no-reply@homely.test',
        );
    }
}
