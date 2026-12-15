<?php

namespace App\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Espace modérateur : consultation des comptes en lecture seule.
 * Protégé deux fois : access_control (^/mod) et #[IsGranted] ci-dessous.
 */
#[IsGranted('ROLE_MOD')]
#[Route('/mod')]
final class ModController extends AbstractController
{
    #[Route('/utilisateurs', name: 'mod_user_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('mod/index.html.twig', [
            // de l'inscription la plus récente à la plus ancienne
            'users' => $userRepository->findBy([], ['createdAt' => 'DESC']),
        ]);
    }
}
