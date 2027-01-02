<?php

namespace App\Controller;

use App\Entity\User;
use App\Exception\LastAdminException;
use App\Service\AccountDeleter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class AccountController extends AbstractController
{
    #[Route('/compte/supprimer', name: 'app_account_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        AccountDeleter $accountDeleter,
        Security $security,
    ): Response {
        if (!$this->isCsrfTokenValid('account_delete', (string) $request->request->get('_csrf_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        /** @var User $user */
        $user = $this->getUser();
        $back = $user->getFoyers()->isEmpty() ? 'app_foyers' : 'app_settings';

        if (!$passwordHasher->isPasswordValid($user, (string) $request->request->get('password'))) {
            $this->addFlash('error', 'Mot de passe incorrect.');

            return $this->redirectToRoute($back);
        }

        try {
            $accountDeleter->delete($user);
        } catch (LastAdminException $e) {
            $this->addFlash('error', $e->getMessage());

            return $this->redirectToRoute($back);
        }

        $security->logout(false);
        $this->addFlash('success', 'Ton compte a été supprimé.');

        return $this->redirectToRoute('app_login');
    }
}
