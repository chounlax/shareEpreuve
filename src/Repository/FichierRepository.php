<?php

namespace App\Repository;

use App\Entity\Fichier;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Fichier>
 */
class FichierRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Fichier::class);
    }

    /**
     * Les fichiers envoyés par l'utilisateur, du plus récent au plus ancien.
     *
     * @return Fichier[]
     */
    public function findMesFichiers(User $user): array
    {
        return $this->findBy(['proprietaire' => $user], ['dateEnvoi' => 'DESC', 'id' => 'DESC']);
    }

    /**
     * Les fichiers que d'autres utilisateurs ont partagés avec lui.
     *
     * @return Fichier[]
     */
    public function findPartagesAvec(User $user): array
    {
        return $this->createQueryBuilder('f')
            ->innerJoin('f.partageAvec', 'destinataire')
            ->innerJoin('f.proprietaire', 'p')
            ->addSelect('p')
            ->andWhere('destinataire = :user')
            ->setParameter('user', $user)
            ->orderBy('f.dateEnvoi', 'DESC')
            ->addOrderBy('f.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
