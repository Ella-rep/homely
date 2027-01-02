<?php

namespace App\Controller;

use App\Service\PasswordReset;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PasswordResetController extends AbstractController
{
    #[Route('/mot-de-passe-oublie', name: 'app_forgot_password', methods: ['GET', 'POST'])]
    public function forgot(Request $request, PasswordReset $passwordReset): Response
    {
        if ($request->isMethod('POST')) {
            $this->assertCsrf($request, 'forgot_password');
            $passwordReset->request((string) $request->request->get('email'));
            // Même réponse que le compte existe ou non.
            $this->addFlash('success', 'Si un compte existe pour cet e-mail, un lien vient de partir (pense aux indésirables).');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/forgot.html.twig');
    }

    #[Route('/mot-de-passe/{token}', name: 'app_reset_password', requirements: ['token' => '[a-f0-9]{64}'], methods: ['GET', 'POST'])]
    public function reset(string $token, Request $request, PasswordReset $passwordReset): Response
    {
        $user = $passwordReset->findValid($token);
        $error = null;

        if ($user !== null && $request->isMethod('POST')) {
            $this->assertCsrf($request, 'reset_password');
            $password = (string) $request->request->get('password');

            if (mb_strlen($password) < 8) {
                $error = 'Le mot de passe doit faire au moins 8 caractères.';
            } elseif ($password !== (string) $request->request->get('password_confirm')) {
                $error = 'Les deux mots de passe ne correspondent pas.';
            } else {
                $passwordReset->reset($user, $password);
                $this->addFlash('success', 'Mot de passe modifié, tu peux te connecter.');

                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('security/reset.html.twig', ['valid' => $user !== null, 'error' => $error, 'token' => $token]);
    }

    private function assertCsrf(Request $request, string $id): void
    {
        if (!$this->isCsrfTokenValid($id, (string) $request->request->get('_csrf_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
