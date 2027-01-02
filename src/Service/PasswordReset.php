<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** « Mot de passe oublié » : lien à usage unique envoyé par e-mail. */
final class PasswordReset
{
    private const TTL_MINUTES = 30;
    private const RESEND_DELAY_MINUTES = 2;

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly string $defaultUri,
        private readonly string $mailerFrom,
    ) {
    }

    /** @return bool vrai si un e-mail est parti (ne jamais l'exposer au public). */
    public function request(string $email): bool
    {
        $user = $this->userRepository->findOneByEmail(trim($email));
        if ($user === null) {
            return false;
        }

        $tooSoon = new \DateTimeImmutable(sprintf('+%d minutes', self::TTL_MINUTES - self::RESEND_DELAY_MINUTES));
        if ($user->getResetTokenExpiresAt() > $tooSoon) {
            return false;
        }

        $token = bin2hex(random_bytes(32));
        $user->setResetToken(hash('sha256', $token), new \DateTimeImmutable(sprintf('+%d minutes', self::TTL_MINUTES)));
        $this->entityManager->flush();

        // DEFAULT_URI et non l'hôte de la requête, que le client peut falsifier.
        $link = rtrim($this->defaultUri, '/').'/mot-de-passe/'.$token;

        try {
            $this->mailer->send((new Email())
                ->from($this->mailerFrom)
                ->to($user->getEmail())
                ->subject('Homely : nouveau mot de passe')
                ->text(sprintf(
                    "Bonjour %s,\n\nChoisis un nouveau mot de passe (lien valable %d minutes) :\n%s\n\nSi tu n'as rien demandé, ignore ce message.",
                    $user->getPseudo(),
                    self::TTL_MINUTES,
                    $link,
                )));
        } catch (\Throwable $e) {
            $this->logger->error('E-mail de réinitialisation non envoyé.', ['exception' => $e]);
            $user->setResetToken(null, null);
            $this->entityManager->flush();

            return false;
        }

        return true;
    }

    public function findValid(string $token): ?User
    {
        $user = $this->userRepository->findOneBy(['resetTokenHash' => hash('sha256', $token)]);

        return $user !== null && $user->getResetTokenExpiresAt() > new \DateTimeImmutable() ? $user : null;
    }

    public function reset(User $user, string $password): void
    {
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $user->setResetToken(null, null);
        $this->entityManager->flush();
    }
}
