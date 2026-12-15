<?php

namespace App\Tests\Controller;

use App\Tests\ApplicationTestCase;

// Modification du profil : le serveur applique les mêmes règles que public/js/formProfile.js.
// Le JS n'est qu'un confort : ces tests envoient le formulaire SANS JS, comme le ferait un attaquant.
class ProfilTest extends ApplicationTestCase
{
    /** Alice envoie le formulaire « Modifier mon profil » avec les valeurs données. */
    private function modifierProfil(array $donnees): void
    {
        $this->connecterEn('alice@test.fr');
        $this->envoyerFormulaire('/private/profil/modifier', 'profile_form', $donnees);
    }

    // Un nom avec l'apostrophe ’ (celle des téléphones) est accepté et enregistré
    public function testNomAvecApostropheTypographiqueAccepte(): void
    {
        $this->modifierProfil(['nom' => 'D’Hondt', 'ville' => 'Y']);

        $this->assertResponseRedirects();
        $alice = $this->utilisateur('alice@test.fr');
        $this->assertSame('D’Hondt', $alice->getNom());
        $this->assertSame('Y', $alice->getVille());
    }

    // Un nom avec un chiffre est refusé par le serveur, même si on contourne le JS
    public function testNomAvecChiffreRefuse(): void
    {
        $this->modifierProfil(['nom' => 'Martin3']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'Le nom contient des caractères invalides.');

        // Le formulaire a modifié l'objet en mémoire, mais rien n'a été enregistré :
        // on vide la mémoire de Doctrine pour relire Alice depuis la base.
        static::getContainer()->get('doctrine')->getManager()->clear();
        $this->assertSame('Martin', $this->utilisateur('alice@test.fr')->getNom());
    }
}
