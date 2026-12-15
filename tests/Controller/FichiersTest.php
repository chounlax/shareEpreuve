<?php

namespace App\Tests\Controller;

use App\Entity\Fichier;
use App\Repository\FichierRepository;
use App\Service\FichierStorage;
use App\Tests\ApplicationTestCase;

/**
 * Envoi, téléchargement, partage et suppression des fichiers.
 */
class FichiersTest extends ApplicationTestCase
{
    private string $dossierTemporaire;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dossierTemporaire = sys_get_temp_dir() . '/share_' . bin2hex(random_bytes(4));
        mkdir($this->dossierTemporaire);
    }

    protected function tearDown(): void
    {
        // la base est remise à zéro toute seule, pas le disque
        $stockage = static::getContainer()->getParameter('fichiers_directory');
        foreach ([$stockage, $this->dossierTemporaire] as $dossier) {
            array_map('unlink', glob($dossier . '/*') ?: []);
        }
        rmdir($this->dossierTemporaire);
        parent::tearDown();
    }

    private function envoyer(string $nom, string $contenu): void
    {
        $chemin = $this->dossierTemporaire . '/' . $nom;
        file_put_contents($chemin, $contenu);
        $form = $this->client->request('GET', '/private/fichiers')->filter('form[name="fichier_form"]')->form();
        $form['fichier_form[fichier]']->upload($chemin);
        $this->client->submit($form);
    }

    private function fichier(string $nom): ?Fichier
    {
        return static::getContainer()->get(FichierRepository::class)->findOneBy(['nomOriginal' => $nom]);
    }

    private function chemin(Fichier $fichier): string
    {
        return static::getContainer()->get(FichierStorage::class)->chemin($fichier);
    }

    /** Alice envoie cours.txt ; retourne son id. */
    private function fichierDAlice(): int
    {
        $this->connecterEn('alice@test.fr');
        $this->envoyer('cours.txt', 'Contenu du cours');

        return $this->fichier('cours.txt')->getId();
    }

    public function testVisiteurRedirige(): void
    {
        $this->client->request('GET', '/private/fichiers');
        $this->assertResponseRedirects('/login');
    }

    public function testAliceEnvoieEtTelechargeSonFichier(): void
    {
        $id = $this->fichierDAlice();
        $this->assertResponseRedirects('/private/fichiers');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.table', 'cours.txt');

        $this->client->request('GET', "/private/fichiers/$id/telecharger");
        $this->assertResponseIsSuccessful();
        $this->assertSame('Contenu du cours', $this->client->getInternalResponse()->getContent());
        $this->assertStringContainsString('attachment', $this->client->getResponse()->headers->get('Content-Disposition'));
    }

    public function testExtensionInterditeRefusee(): void
    {
        $this->connecterEn('alice@test.fr');
        $this->envoyer('pirate.php', '<?php echo 1;');
        $this->assertResponseStatusCodeSame(422);
        $this->assertNull($this->fichier('pirate.php'));
    }

    public function testFauxPdfRefuse(): void
    {
        $this->connecterEn('alice@test.fr');
        $this->envoyer('faux.pdf', '<?php echo 1;');
        $this->assertResponseStatusCodeSame(422);
        $this->assertNull($this->fichier('faux.pdf'));
    }

    public function testFichierTropGrosRefuse(): void
    {
        $this->connecterEn('alice@test.fr');
        $this->envoyer('gros.txt', str_repeat('a', 2_000_001));
        $this->assertResponseStatusCodeSame(422);
        $this->assertNull($this->fichier('gros.txt'));
    }

    public function testBobNAccedePasAuFichierDAlice(): void
    {
        $id = $this->fichierDAlice();

        // même l'administrateur n'a pas accès aux fichiers privés
        foreach (['bob@test.fr', 'admin@test.fr'] as $email) {
            $this->connecterEn($email);
            foreach ([['GET', 'telecharger'], ['GET', 'partager'], ['POST', 'supprimer']] as [$methode, $action]) {
                $this->client->request($methode, "/private/fichiers/$id/$action");
                $this->assertResponseStatusCodeSame(403);
            }
        }
        $this->assertNotNull($this->fichier('cours.txt'));
    }

    public function testPartagePuisRetrait(): void
    {
        $id = $this->fichierDAlice();
        $this->envoyerFormulaire("/private/fichiers/$id/partager", 'partage_form', ['email' => 'bob@test.fr']);
        $this->assertResponseRedirects("/private/fichiers/$id/partager");

        // Bob peut télécharger, mais ni partager ni supprimer
        $this->connecterEn('bob@test.fr');
        $this->client->request('GET', '/private/fichiers');
        $this->assertSelectorTextContains('body', 'cours.txt');
        $this->client->request('GET', "/private/fichiers/$id/telecharger");
        $this->assertResponseIsSuccessful();
        $this->client->request('GET', "/private/fichiers/$id/partager");
        $this->assertResponseStatusCodeSame(403);
        $this->client->request('POST', "/private/fichiers/$id/supprimer");
        $this->assertResponseStatusCodeSame(403);

        // Alice retire l'accès avec le vrai bouton
        $this->connecterEn('alice@test.fr');
        $crawler = $this->client->request('GET', "/private/fichiers/$id/partager");
        $this->client->submit($crawler->filter('form[action$="/retirer"]')->form());
        $this->assertResponseRedirects("/private/fichiers/$id/partager");

        $this->connecterEn('bob@test.fr');
        $this->client->request('GET', "/private/fichiers/$id/telecharger");
        $this->assertResponseStatusCodeSame(403);
    }

    public function testPartageRefuse(): void
    {
        $id = $this->fichierDAlice();
        // inconnu, soi-même, compte suspendu
        foreach (['inconnu@test.fr', 'alice@test.fr', 'carole@test.fr'] as $email) {
            $this->envoyerFormulaire("/private/fichiers/$id/partager", 'partage_form', ['email' => $email]);
            $this->assertResponseStatusCodeSame(422);
        }
        $this->assertCount(0, $this->fichier('cours.txt')->getPartageAvec());
    }

    public function testSuppressionDuFichier(): void
    {
        $id = $this->fichierDAlice();
        $chemin = $this->chemin($this->fichier('cours.txt'));
        $this->assertFileExists($chemin);

        $crawler = $this->client->request('GET', '/private/fichiers');
        $this->client->submit($crawler->filter("form[action$=\"/$id/supprimer\"]")->form());
        $this->assertResponseRedirects('/private/fichiers');
        $this->assertNull($this->fichier('cours.txt'));
        $this->assertFileDoesNotExist($chemin);
    }

    public function testSuppressionDuCompteSupprimeSesFichiers(): void
    {
        $this->fichierDAlice();
        $chemin = $this->chemin($this->fichier('cours.txt'));
        $aliceId = $this->utilisateur('alice@test.fr')->getId();

        $this->connecterEn('admin@test.fr');
        $crawler = $this->client->request('GET', '/admin/utilisateurs');
        $this->client->submit($crawler->filter("form[action$=\"/$aliceId/supprimer\"]")->form());

        $this->assertNull($this->utilisateur('alice@test.fr'));
        $this->assertNull($this->fichier('cours.txt'));
        $this->assertFileDoesNotExist($chemin);
    }
}
