<?php

namespace App\Controller;

use App\Entity\Fichier;
use App\Entity\User;
use App\Form\FichierFormType;
use App\Form\PartageFormType;
use App\Repository\FichierRepository;
use App\Repository\UserRepository;
use App\Security\Voter\FichierVoter;
use App\Service\FichierStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Gestion et partage des fichiers de l'utilisateur connecté.
 * Les droits sur chaque fichier sont vérifiés par FichierVoter.
 */
#[IsGranted('IS_AUTHENTICATED_FULLY')]
#[Route('/private/fichiers')]
final class FichierController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FichierStorage $storage,
    ) {
    }

    #[Route('', name: 'app_fichier_index', methods: ['GET', 'POST'])]
    public function index(Request $request, FichierRepository $fichierRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(FichierFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $fichier = $this->storage->enregistrer($form->get('fichier')->getData(), $user);
            $this->entityManager->persist($fichier);
            $this->entityManager->flush();
            $this->addFlash('success', sprintf('Le fichier « %s » a été envoyé.', $fichier->getNomOriginal()));

            return $this->redirectToRoute('app_fichier_index');
        }

        return $this->render('fichier/index.html.twig', [
            'form' => $form,
            'mesFichiers' => $fichierRepository->findMesFichiers($user),
            'fichiersPartages' => $fichierRepository->findPartagesAvec($user),
        ]);
    }

    #[Route('/{id}/telecharger', name: 'app_fichier_download', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(FichierVoter::TELECHARGER, subject: 'fichier')]
    public function telecharger(Fichier $fichier): Response
    {
        $chemin = $this->storage->chemin($fichier);
        if (!is_file($chemin)) {
            throw $this->createNotFoundException('Fichier introuvable sur le serveur.');
        }

        // « attachment » : toujours téléchargé, jamais exécuté dans la page
        $response = $this->file($chemin, $fichier->getNomOriginal(), ResponseHeaderBag::DISPOSITION_ATTACHMENT);
        $response->headers->set('Content-Type', $fichier->getMimeType());
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->setPrivate();

        return $response;
    }

    #[Route('/{id}/partager', name: 'app_fichier_share', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(FichierVoter::GERER, subject: 'fichier')]
    public function partager(Request $request, Fichier $fichier, UserRepository $userRepository): Response
    {
        $form = $this->createForm(PartageFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $destinataire = $userRepository->findOneBy(['email' => $form->get('email')->getData()]);

            if (null === $destinataire || !$destinataire->isActive()) {
                $form->get('email')->addError(new FormError('Aucun utilisateur actif avec cette adresse e-mail.'));
            } elseif ($destinataire === $this->getUser()) {
                $form->get('email')->addError(new FormError('Ce fichier vous appartient déjà.'));
            } elseif ($fichier->estPartageAvec($destinataire)) {
                $form->get('email')->addError(new FormError('Le fichier est déjà partagé avec cette personne.'));
            } else {
                $fichier->partagerAvec($destinataire);
                $this->entityManager->flush();
                $this->addFlash('success', sprintf('Le fichier est maintenant partagé avec %s.', $destinataire->getNomComplet()));

                return $this->redirectToRoute('app_fichier_share', ['id' => $fichier->getId()]);
            }
        }

        return $this->render('fichier/share.html.twig', [
            'form' => $form,
            'fichier' => $fichier,
        ]);
    }

    #[Route('/{id}/partager/{userId}/retirer', name: 'app_fichier_unshare', requirements: ['id' => '\d+', 'userId' => '\d+'], methods: ['POST'])]
    #[IsGranted(FichierVoter::GERER, subject: 'fichier')]
    public function retirerPartage(
        Request $request,
        #[MapEntity(id: 'id')] Fichier $fichier,
        #[MapEntity(id: 'userId')] User $destinataire,
    ): Response {
        if (!$this->isCsrfTokenValid('unshare' . $fichier->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $fichier->retirerPartage($destinataire);
        $this->entityManager->flush();
        $this->addFlash('success', sprintf('%s n\'a plus accès au fichier.', $destinataire->getNomComplet()));

        return $this->redirectToRoute('app_fichier_share', ['id' => $fichier->getId()]);
    }

    #[Route('/{id}/supprimer', name: 'app_fichier_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(FichierVoter::GERER, subject: 'fichier')]
    public function supprimer(Request $request, Fichier $fichier): Response
    {
        if (!$this->isCsrfTokenValid('delete-fichier' . $fichier->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        // le fichier sur le disque est supprimé par FichierCleanupListener
        $this->entityManager->remove($fichier);
        $this->entityManager->flush();
        $this->addFlash('success', sprintf('Le fichier « %s » a été supprimé.', $fichier->getNomOriginal()));

        return $this->redirectToRoute('app_fichier_index');
    }
}
