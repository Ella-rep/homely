<?php

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * Période de vacances d'un foyer : ses jours ne comptent pas dans le
 * vieillissement des tâches (voir Dirtiness). endedAt null = en cours.
 */
#[ORM\Entity]
#[ORM\Table(name: 'vacation_period')]
class VacationPeriod
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Foyer::class, inversedBy: 'vacationPeriods')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Foyer $foyer;

    #[ORM\Column]
    private DateTimeImmutable $startedAt;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $endedAt = null;

    public function __construct(Foyer $foyer, DateTimeImmutable $startedAt)
    {
        $this->foyer = $foyer;
        $this->startedAt = $startedAt;
    }

    public function getStartedAt(): DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getEndedAt(): ?DateTimeImmutable
    {
        return $this->endedAt;
    }

    public function end(DateTimeImmutable $at): void
    {
        $this->endedAt = $at;
    }
}
