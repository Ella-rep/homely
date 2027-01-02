<?php

namespace App\Controller;

use App\Entity\AdminAuditLog;
use App\Entity\User;
use App\Exception\LastAdminException;
use App\Repository\AdminAuditLogRepository;
use App\Repository\FoyerRepository;
use App\Repository\UserRepository;
use App\Service\AccountDeleter;
use App\Service\AdminGuard;
use App\Service\PasswordReset;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin')]
final class AdminController extends AbstractController
{
    private const USERS_PER_PAGE = 12;
    private const LOGS_PER_PAGE = 25;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly AdminGuard $guard,
    ) {
    }

    #[Route('', name: 'app_admin', methods: ['GET'])]
    public function index(Request $request, FoyerRepository $foyerRepository, AdminAuditLogRepository $auditLogs): Response
    {
        $search = trim((string) $request->query->get('q', ''));
        $query = $this->userRepository->createQueryBuilder('u')->orderBy('u.createdAt', 'DESC');
        if ($search !== '') {
            $query->andWhere('LOWER(u.email) LIKE :term OR LOWER(u.pseudo) LIKE :term')
                ->setParameter('term', '%'.addcslashes(mb_strtolower($search), '%_\\').'%');
        }

        $total = (int) (clone $query)->resetDQLPart('orderBy')->select('COUNT(u.id)')->getQuery()->getSingleScalarResult();
        $pages = max(1, (int) ceil($total / self::USERS_PER_PAGE));
        $page = min($pages, max(1, $request->query->getInt('page', 1)));

        $logPages = max(1, (int) ceil($auditLogs->count([]) / self::LOGS_PER_PAGE));
        $logPage = min($logPages, max(1, $request->query->getInt('journal', 1)));

        return $this->render('admin/index.html.twig', [
            'kpis' => $this->kpis($foyerRepository),
            'users' => $query->setFirstResult(($page - 1) * self::USERS_PER_PAGE)->setMaxResults(self::USERS_PER_PAGE)->getQuery()->getResult(),
            'search' => $search,
            'page' => $page,
            'pages' => $pages,
            'logs' => $auditLogs->findBy([], ['createdAt' => 'DESC', 'id' => 'DESC'], self::LOGS_PER_PAGE, ($logPage - 1) * self::LOGS_PER_PAGE),
            'logPage' => $logPage,
            'logPages' => $logPages,
        ]);
    }

    #[Route('/utilisateurs', name: 'app_admin_create', methods: ['POST'])]
    public function create(Request $request, UserPasswordHasherInterface $passwordHasher, ValidatorInterface $validator): Response
    {
        $this->assertCsrf($request);

        $email = strtolower(trim((string) $request->request->get('email')));
        $pseudo = trim((string) $request->request->get('pseudo'));
        $password = (string) $request->request->get('password');

        $error = match (true) {
            $email === '' || $validator->validate($email, new Email())->count() > 0 => 'Adresse email invalide.',
            $this->userRepository->findOneByEmail($email) !== null => 'Un compte existe déjà avec cet email.',
            $pseudo === '' || mb_strlen($pseudo) > 60 => 'Le pseudo est obligatoire (60 caractères max).',
            mb_strlen($password) < 8 => 'Le mot de passe doit faire au moins 8 caractères.',
            default => null,
        };
        if ($error !== null) {
            $this->addFlash('error', $error);

            return $this->redirectToRoute('app_admin');
        }

        $user = (new User())->setEmail($email)->setPseudo($pseudo);
        $user->setPassword($passwordHasher->hashPassword($user, $password));
        $this->entityManager->persist($user);
        $this->log('Compte créé', $email);
        $this->entityManager->flush();
        $this->addFlash('success', sprintf('Compte de %s créé.', $pseudo));

        return $this->redirectToRoute('app_admin');
    }

    #[Route('/utilisateurs/{id}/role', name: 'app_admin_role', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function role(int $id, Request $request): Response
    {
        $target = $this->guardedTarget($id, $request);
        if ($target !== null) {
            $makeAdmin = !$target->isAdmin();
            $target->setRoles($makeAdmin ? ['ROLE_ADMIN'] : []);
            $this->log($makeAdmin ? 'Rôle admin ajouté' : 'Rôle admin retiré', $target->getEmail());
            $this->entityManager->flush();
            $this->addFlash('success', 'Rôle mis à jour.');
        }

        return $this->redirectToRoute('app_admin');
    }

    #[Route('/utilisateurs/{id}/reset', name: 'app_admin_reset', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function reset(int $id, Request $request, PasswordReset $passwordReset): Response
    {
        $target = $this->guardedTarget($id, $request, false);
        if ($target !== null) {
            if ($passwordReset->request($target->getEmail())) {
                $this->log('Lien de reset envoyé', $target->getEmail());
                $this->entityManager->flush();
                $this->addFlash('success', 'Lien envoyé.');
            } else {
                $this->addFlash('error', 'Aucun envoi : réessaie dans 2 minutes ou vérifie le SMTP.');
            }
        }

        return $this->redirectToRoute('app_admin');
    }

    #[Route('/utilisateurs/{id}/supprimer', name: 'app_admin_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request, AccountDeleter $accountDeleter): Response
    {
        $target = $this->guardedTarget($id, $request);
        if ($target !== null) {
            $email = $target->getEmail();
            try {
                // Persisté avant : le flush de la suppression enregistre les deux ensemble.
                $this->log('Compte supprimé', $email);
                $accountDeleter->delete($target);
                $this->addFlash('success', 'Compte supprimé.');
            } catch (LastAdminException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_admin');
    }

    /** @return array<string, int> libellé => valeur */
    private function kpis(FoyerRepository $foyerRepository): array
    {
        $db = $this->entityManager->getConnection();
        $since = (new \DateTimeImmutable('-7 days'))->format('Y-m-d H:i:s');
        $done = 'SELECT done_by, done_at FROM task_log UNION ALL SELECT done_by, done_at FROM special_task_log';

        return [
            'Utilisateurs' => $this->userRepository->count([]),
            'Nouveaux (7 j)' => (int) $db->fetchOne('SELECT COUNT(*) FROM "user" WHERE created_at >= ?', [$since]),
            'Actifs (7 j)' => (int) $db->fetchOne("SELECT COUNT(DISTINCT done_by) FROM ($done) d WHERE done_at >= ?", [$since]),
            'Foyers' => $foyerRepository->count([]),
            'Tâches faites (7 j)' => (int) $db->fetchOne("SELECT COUNT(*) FROM ($done) d WHERE done_at >= ?", [$since]),
        ];
    }

    /** Compte visé, ou null (message flash posé) si l'action est interdite. */
    private function guardedTarget(int $id, Request $request, bool $protectLastAdmin = true): ?User
    {
        $this->assertCsrf($request);

        $target = $this->userRepository->find($id) ?? throw $this->createNotFoundException('Compte introuvable.');
        /** @var User $actor */
        $actor = $this->getUser();

        $adminCount = $protectLastAdmin ? $this->userRepository->countAdmins() : \PHP_INT_MAX;
        $reason = $this->guard->denialReason($actor, $target, $adminCount);
        if ($reason !== null) {
            $this->addFlash('error', $reason);

            return null;
        }

        return $target;
    }

    private function log(string $action, string $targetEmail): void
    {
        $this->entityManager->persist(new AdminAuditLog($action, $this->getUser()->getUserIdentifier(), $targetEmail));
    }

    private function assertCsrf(Request $request): void
    {
        if (!$this->isCsrfTokenValid('admin', (string) $request->request->get('_csrf_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
