<?php

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Points gagnés pour une tâche faite. Séparé des historiques : supprimer une
 * tâche n'efface pas les points. Une seule ligne par tâche et par jour
 * (écriture et lecture dans PointBook).
 */
#[ORM\Entity]
#[ORM\Table(name: 'point_entry')]
#[ORM\UniqueConstraint(name: 'UNIQ_POINT_ENTRY_TASK_DAY', columns: ['task_key', 'earned_on'])]
class PointEntry
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: Foyer::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Foyer $foyer = null;

    /** « r12 » (tâche de pièce) ou « s5 » (tâche ponctuelle). */
    #[ORM\Column(length: 20)]
    private string $taskKey = '';

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private ?DateTimeImmutable $earnedOn = null;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $points = 1;
}
