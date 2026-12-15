<?php

namespace App\Security\Voter;

use App\Entity\Fichier;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Qui peut faire quoi sur un fichier (protection IDOR) :
 * - télécharger : le propriétaire et les personnes avec qui il est partagé ;
 * - gérer (partager, supprimer) : le propriétaire uniquement, même un administrateur ne peut pas.
 *
 * @extends Voter<string, Fichier>
 */
final class FichierVoter extends Voter
{
    public const TELECHARGER = 'FICHIER_TELECHARGER';
    public const GERER = 'FICHIER_GERER';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::TELECHARGER, self::GERER], true) && $subject instanceof Fichier;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        $estProprietaire = $subject->getProprietaire()->getId() === $user->getId();

        return match ($attribute) {
            self::GERER => $estProprietaire,
            self::TELECHARGER => $estProprietaire || $subject->estPartageAvec($user),
            default => false,
        };
    }
}
