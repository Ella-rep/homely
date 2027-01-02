<?php

namespace App\Entity;

use App\Repository\AdminAuditLogRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/** Trace d'une action faite depuis l'administration. */
#[ORM\Entity(repositoryClass: AdminAuditLogRepository::class)]
class AdminAuditLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\Column(length: 60)]
        private string $action,
        #[ORM\Column(length: 180)]
        private string $adminEmail,
        #[ORM\Column(length: 180)]
        private string $targetEmail,
    ) {
        $this->createdAt = new DateTimeImmutable();
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getAdminEmail(): string
    {
        return $this->adminEmail;
    }

    public function getTargetEmail(): string
    {
        return $this->targetEmail;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
