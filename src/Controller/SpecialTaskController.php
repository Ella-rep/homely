<?php

namespace App\Controller;

use App\Service\PointBook;
use App\Entity\SpecialTask;
use App\Entity\SpecialTaskLog;
use App\Entity\User;
use App\Repository\SpecialTaskRepository;
use App\Service\CurrentFoyer;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Tâches ponctuelles du foyer actif (affichées sur l'accueil). */
#[IsGranted('ROLE_USER')]
final class SpecialTaskController extends AbstractController
{
    public function __construct(
        private readonly SpecialTaskRepository $specialTaskRepository,
        private readonly CurrentFoyer $currentFoyer,
        private readonly EntityManagerInterface $entityManager,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly PointBook $pointBook,
    ) {
    }

    #[Route('/ponctuelles', name: 'app_special_task_create', methods: ['POST'])]
    public function create(Request $request): Response
    {
        $this->checkCsrf('add_special_task', $request);

        $label = trim((string) $request->request->get('name'));
        if ($label === '' || mb_strlen($label) > 255) {
            $this->addFlash('error', 'Le nom de la tâche est obligatoire (255 caractères max).');

            return $this->redirectToRoute('app_menage');
        }

        $dueDate = null;
        $dueRaw = trim((string) $request->request->get('dueDate'));
        if ($dueRaw !== '') {
            $dueDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dueRaw);
            if ($dueDate === false) {
                $this->addFlash('error', 'Date d\'échéance invalide.');

                return $this->redirectToRoute('app_menage');
            }
        }

        $notes = trim((string) $request->request->get('notes'));

        $task = new SpecialTask();
        $task->setFoyer($this->currentFoyer->get() ?? throw $this->createNotFoundException('Aucun foyer.'));
        $task->setLabel($label);
        $task->setNotes($notes !== '' ? $notes : null);
        $task->setDueDate($dueDate);
        $task->setPoints(PointBook::clamp((int) $request->request->get('points', $task->getPoints())));

        $this->entityManager->persist($task);
        $this->entityManager->flush();

        $this->addFlash('success', sprintf('Tâche ponctuelle "%s" ajoutée.', $label));

        return $this->redirectToRoute('app_menage');
    }

    #[Route('/ponctuelles/{id}/update', name: 'app_special_task_update', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function update(int $id, Request $request): Response
    {
        $task = $this->findOrFail($id);
        $this->checkCsrf('update_special_task', $request);

        $label = trim((string) $request->request->get('name'));
        if ($label === '' || mb_strlen($label) > 255) {
            $this->addFlash('error', 'Le nom de la tâche est obligatoire (255 caractères max).');

            return $this->redirectToRoute('app_menage');
        }

        $dueDate = null;
        $dueRaw = trim((string) $request->request->get('dueDate'));
        if ($dueRaw !== '') {
            $dueDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dueRaw);
            if ($dueDate === false) {
                $this->addFlash('error', 'Date d\'échéance invalide.');

                return $this->redirectToRoute('app_menage');
            }
        }

        $notes = trim((string) $request->request->get('notes'));

        $task->setLabel($label);
        $task->setNotes($notes !== '' ? $notes : null);
        $task->setDueDate($dueDate);
        $task->setPoints(PointBook::clamp((int) $request->request->get('points', $task->getPoints())));
        $this->entityManager->flush();

        $this->addFlash('success', sprintf('Tâche "%s" mise à jour.', $label));

        return $this->redirectToRoute('app_menage');
    }

    #[Route('/ponctuelles/{id}/complete', name: 'app_special_task_complete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function complete(int $id, Request $request): Response
    {
        $task = $this->findOrFail($id);
        $this->checkCsrf('complete_special_task', $request);

        /** @var User $user */
        $user = $this->getUser();
        $now = new DateTimeImmutable();

        $log = new SpecialTaskLog();
        $log->setDoneAt($now);
        $log->setDoneBy($user);
        $task->addLog($log);

        $task->setDoneAt($now); // exceptionnelle : faite une fois => archivée
        $this->addFlash('success', sprintf('« %s » faite ✓', $task->getLabel()));

        $this->entityManager->persist($log);
        $this->entityManager->flush();
        $this->pointBook->award($user, $task, $now);

        return $this->redirectToRoute('app_menage');
    }

    #[Route('/ponctuelles/{id}/delete', name: 'app_special_task_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $task = $this->findOrFail($id);
        $this->checkCsrf('delete_special_task', $request);

        $label = $task->getLabel();
        $this->entityManager->remove($task);
        $this->entityManager->flush();

        $this->addFlash('success', sprintf('Tâche "%s" supprimée.', $label));

        return $this->redirectToRoute('app_menage');
    }

    private function findOrFail(int $id): SpecialTask
    {
        $task = $this->specialTaskRepository->find($id);

        /** @var User $user */
        $user = $this->getUser();

        if (!$task instanceof SpecialTask || !$task->getFoyer() || !$user->getFoyers()->contains($task->getFoyer())) {
            throw $this->createNotFoundException('Tâche introuvable.');
        }

        return $task;
    }

    private function checkCsrf(string $id, Request $request): void
    {
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken($id, (string) $request->request->get('_csrf_token')))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
