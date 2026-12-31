<?php

namespace App\Entity;

use App\Repository\FoyerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use DateTimeImmutable;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Un foyer partagé entre plusieurs personnes (ex: un couple). Toutes les
 * pièces appartiennent à un foyer ; on rejoint un foyer existant avec son
 * code d'invitation, ou on en crée un nouveau à l'inscription.
 */
#[ORM\Entity(repositoryClass: FoyerRepository::class)]
class Foyer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 80)]
    private string $name = '';

    /** Code court à partager pour rejoindre le foyer (ex: "7K3PQR"). */
    #[ORM\Column(length: 8, unique: true)]
    private string $inviteCode = '';

    #[ORM\Column]
    private DateTimeImmutable $createdAt;

    /** Créateur du foyer : seul à pouvoir le supprimer. */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $owner = null;

    /** @var Collection<int, User> */
    #[ORM\ManyToMany(targetEntity: User::class, mappedBy: 'foyers')]
    private Collection $users;

    /** @var Collection<int, Room> */
    #[ORM\OneToMany(mappedBy: 'foyer', targetEntity: Room::class)]
    private Collection $rooms;

    /** @var Collection<int, VacationPeriod> */
    #[ORM\OneToMany(mappedBy: 'foyer', targetEntity: VacationPeriod::class, cascade: ['persist'])]
    private Collection $vacationPeriods;

    public function __construct()
    {
        $this->users = new ArrayCollection();
        $this->rooms = new ArrayCollection();
        $this->vacationPeriods = new ArrayCollection();
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getInviteCode(): string
    {
        return $this->inviteCode;
    }

    public function setInviteCode(string $inviteCode): static
    {
        $this->inviteCode = $inviteCode;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->owner !== null && $this->owner->getId() === $user->getId();
    }

    /**
     * @return Collection<int, User>
     */
    public function getUsers(): Collection
    {
        return $this->users;
    }

    /**
     * @return Collection<int, Room>
     */
    public function getRooms(): Collection
    {
        return $this->rooms;
    }

    /**
     * @return Collection<int, VacationPeriod>
     */
    public function getVacationPeriods(): Collection
    {
        return $this->vacationPeriods;
    }

    public function getCurrentVacation(): ?VacationPeriod
    {
        foreach ($this->vacationPeriods as $period) {
            if ($period->getEndedAt() === null) {
                return $period;
            }
        }

        return null;
    }

    /** Sans effet si le foyer est déjà en vacances. */
    public function startVacation(DateTimeImmutable $at): void
    {
        if ($this->getCurrentVacation() === null) {
            $this->vacationPeriods->add(new VacationPeriod($this, $at));
        }
    }

    /** Ferme toutes les périodes ouvertes (double départ simultané compris). */
    public function endVacation(DateTimeImmutable $at): void
    {
        foreach ($this->vacationPeriods as $period) {
            if ($period->getEndedAt() === null) {
                $period->end($at);
            }
        }
    }
}
