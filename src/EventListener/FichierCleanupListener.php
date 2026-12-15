<?php

namespace App\EventListener;

use App\Entity\Fichier;
use App\Entity\User;
use App\Repository\FichierRepository;
use App\Service\FichierStorage;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Events;

/**
 * Évite les fichiers orphelins sur le disque quand un fichier ou un compte est supprimé.
 */
#[AsEntityListener(event: Events::preRemove, method: 'avantSuppressionUser', entity: User::class)]
#[AsEntityListener(event: Events::postRemove, method: 'apresSuppressionFichier', entity: Fichier::class)]
final class FichierCleanupListener
{
    public function __construct(
        private readonly FichierRepository $fichierRepository,
        private readonly FichierStorage $storage,
    ) {
    }

    public function avantSuppressionUser(User $user, PreRemoveEventArgs $event): void
    {
        foreach ($this->fichierRepository->findMesFichiers($user) as $fichier) {
            $event->getObjectManager()->remove($fichier);
        }
    }

    public function apresSuppressionFichier(Fichier $fichier): void
    {
        $this->storage->supprimer($fichier);
    }
}
