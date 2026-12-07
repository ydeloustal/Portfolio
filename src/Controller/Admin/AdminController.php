<?php

namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class AdminController extends AbstractController
{
    #[Route('/admin/login', name: 'admin_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $auth): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirect('/admin');
        }

        return $this->render('admin/login.html.twig', [
            'last_email' => $auth->getLastUsername(),
            'error' => $auth->getLastAuthenticationError(),
        ]);
    }

    #[Route('/admin/logout', name: 'admin_logout', methods: ['GET'])]
    public function logout(): never
    {
        throw new \LogicException('Intercepté par le pare-feu.');
    }

    /** Sert l'application React (toutes les routes /admin/*). */
    #[Route('/admin/{path}', name: 'admin', requirements: ['path' => '(?!login|logout|2fa).*'], defaults: ['path' => ''], methods: ['GET'], priority: -10)]
    public function app(string $projectDir): Response
    {
        $manifest = $projectDir.'/public/admin-app/.vite/manifest.json';
        $entry = is_file($manifest) ? (json_decode((string) file_get_contents($manifest), true)['index.html'] ?? null) : null;
        $res = $this->render('admin/app.html.twig', ['entry' => $entry]);
        $res->headers->set('Cache-Control', 'no-store');

        return $res;
    }
}
