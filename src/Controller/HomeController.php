<?php

namespace App\Controller;

use App\Entity\Foyer;
use App\Entity\Room;
use App\Entity\RoomType;
use App\Entity\User;
use App\Service\CurrentFoyer;
use App\Service\Dirtiness;
use App\Service\PointBook;
use App\Repository\RoomRepository;
use App\Repository\RoomTypeRepository;
use App\Repository\SpecialTaskRepository;
use App\Service\RoomCatalog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class HomeController extends AbstractController
{
    private const FALLBACK_ROOM_TYPE = 'Autre';

    public function __construct(
        private readonly CurrentFoyer $currentFoyer,
        private readonly RoomRepository $roomRepository,
        private readonly RoomTypeRepository $roomTypeRepository,
        private readonly SpecialTaskRepository $specialTaskRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(PointBook $pointBook): Response
    {
        return $this->render('home/index.html.twig', $this->menageData() + [
            'todayLabel' => $this->todayLabel(),
            'ranking' => $pointBook->ranking($this->currentFoyer()),
        ]);
    }

    #[Route('/menage', name: 'app_menage', methods: ['GET'])]
    public function menage(): Response
    {
        return $this->render('home/menage.html.twig', $this->menageData() + ['todayLabel' => $this->todayLabel()]);
    }

    /** @return array<string, mixed> */
    private function menageData(): array
    {
        $foyer = $this->currentFoyer();
        $rooms = $this->roomRepository->findBy(['foyer' => $foyer], ['position' => 'ASC']);

        $overdueTotal = 0;
        $dueSoonTotal = 0;
        $allTasks = [];
        foreach ($rooms as $room) {
            $overdueTotal += $room->getOverdueCount();
            $dueSoonTotal += $room->getDueSoonCount();
            foreach ($room->getRoomTasks() as $roomTask) {
                $allTasks[] = $roomTask;
            }
        }
        $urgentTask = Dirtiness::mostUrgent($allTasks);

        // Tâches ponctuelles : comptées dans l'annonce du haut (triées par échéance, la 1re non « à jour » est la plus urgente).
        $specialTasks = $this->specialTaskRepository->findActiveByFoyer($foyer);
        $specialUrgent = null;
        foreach ($specialTasks as $specialTask) {
            if ($specialTask->getStatus() === 'overdue') {
                ++$overdueTotal;
            } elseif ($specialTask->getStatus() === 'due_soon') {
                ++$dueSoonTotal;
            }
            if ($specialUrgent === null && $specialTask->getStatus() !== 'clean') {
                $specialUrgent = $specialTask;
            }
        }
        // Part de tâches à jour (pièces + tâches ponctuelles) ; null s'il n'y a aucune tâche.
        $totalTasks = count($allTasks) + count($specialTasks);
        $cleanTotal = Dirtiness::countByStatus($allTasks, Dirtiness::STATUS_CLEAN);
        foreach ($specialTasks as $specialTask) {
            if ($specialTask->getStatus() === 'clean') {
                ++$cleanTotal;
            }
        }
        $cleanPercent = $totalTasks > 0 ? (int) round($cleanTotal / $totalTasks * 100) : null;

        // La tâche ponctuelle passe en « à faire en premier » si elle est en retard et pas la tâche de pièce, ou s'il n'y a que elle.
        if ($specialUrgent !== null && ($urgentTask === null
            || ($specialUrgent->getStatus() === 'overdue' && $urgentTask->getStatus() !== 'overdue'))) {
            $urgentSpecial = $specialUrgent;
            $urgentTask = null;
        } else {
            $urgentSpecial = null;
        }

        $roomsOverdue = 0;
        $roomsDueSoon = 0;
        foreach ($rooms as $room) {
            if ($room->getStatus() === 'overdue') {
                ++$roomsOverdue;
            } elseif ($room->getStatus() === 'due_soon') {
                ++$roomsDueSoon;
            }
        }
        $summaryLabel = $cleanPercent === null ? "Aucune tâche pour l'instant" : sprintf('La maison est à jour à %d %%', $cleanPercent);
        $parts = [];
        if ($roomsOverdue > 0) {
            $parts[] = sprintf('%d pièce%s en retard', $roomsOverdue, $roomsOverdue > 1 ? 's' : '');
        }
        if ($roomsDueSoon > 0) {
            $parts[] = sprintf('%d bientôt', $roomsDueSoon);
        }
        $summarySub = $parts !== [] ? implode(' · ', $parts) : ($cleanPercent === null ? 'Ajoute une pièce pour commencer' : 'Rien en retard');

        $roomTypes = array_map(
            static fn (RoomType $type): array => [
                'id' => $type->getId(),
                'label' => $type->getLabel(),
                'color' => RoomCatalog::colorFor($type->getLabel()),
            ],
            $this->roomTypeRepository->findBy([], ['id' => 'ASC']),
        );

        return [
            'rooms' => $rooms,
            'summaryLabel' => $summaryLabel,
            'summarySub' => $summarySub,
            'cleanPercent' => $cleanPercent,
            'urgentTask' => $urgentTask,
            'roomTypes' => $roomTypes,
            'specialTasks' => $specialTasks,
            'urgentSpecial' => $urgentSpecial,
        ];
    }

    private function todayLabel(): string
    {
        $days = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
        $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $now = new \DateTimeImmutable();

        return sprintf('%s %d %s', $days[(int) $now->format('w')], (int) $now->format('j'), $months[(int) $now->format('n') - 1]);
    }

    #[Route('/rooms', name: 'app_room_create', methods: ['POST'])]
    public function createRoom(Request $request): Response
    {
        $token = new CsrfToken('add_room', (string) $request->request->get('_csrf_token'));
        if (!$this->csrfTokenManager->isTokenValid($token)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $label = trim((string) $request->request->get('name'));
        $color = (string) $request->request->get('color', '');
        $roomTypeId = (int) $request->request->get('roomTypeId', 0);

        if ($label === '') {
            $this->addFlash('error', 'Le nom de la pièce est obligatoire.');

            return $this->redirectToRoute('app_menage');
        }

        $roomType = $roomTypeId > 0 ? $this->roomTypeRepository->find($roomTypeId) : null;
        $roomType ??= $this->roomTypeRepository->findOneByLabel(self::FALLBACK_ROOM_TYPE);
        if (!$roomType instanceof RoomType) {
            $this->addFlash('error', 'Type de pièce introuvable (catalogue non initialisé ?).');

            return $this->redirectToRoute('app_menage');
        }

        $foyer = $this->currentFoyer();

        if ($this->roomRepository->findOneBy(['foyer' => $foyer, 'label' => $label]) instanceof Room) {
            $this->addFlash('error', sprintf('Une pièce "%s" existe déjà dans ton foyer.', $label));

            return $this->redirectToRoute('app_menage');
        }

        $position = count($this->roomRepository->findBy(['foyer' => $foyer]));

        $room = new Room();
        $room->setLabel($label);
        $room->setRoomType($roomType);
        // Couleur libre refusée : hors palette => couleur suggérée pour le type de pièce.
        $room->setColor(RoomCatalog::canonical($color) ?? RoomCatalog::colorFor($roomType->getLabel()));
        $room->setPosition($position);
        $room->setFoyer($foyer);

        $this->entityManager->persist($room);
        $this->entityManager->flush();

        $this->addFlash('success', sprintf('Pièce "%s" créée.', $label));

        return $this->redirectToRoute('app_menage');
    }

    private function currentFoyer(): Foyer
    {
        return $this->currentFoyer->get() ?? throw $this->createNotFoundException('Aucun foyer.');
    }
}
