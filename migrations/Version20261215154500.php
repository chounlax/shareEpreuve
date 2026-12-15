<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261215154500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Gestion des fichiers et partage entre utilisateurs';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE fichier (id INT AUTO_INCREMENT NOT NULL, nom_original VARCHAR(255) NOT NULL, nom_serveur VARCHAR(64) NOT NULL, mime_type VARCHAR(100) NOT NULL, taille INT NOT NULL, date_envoi DATETIME NOT NULL, proprietaire_id INT NOT NULL, UNIQUE INDEX UNIQ_9B76551F8243586E (nom_serveur), INDEX IDX_9B76551F76C50E4A (proprietaire_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE fichier_partage (fichier_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_50016259F915CFE (fichier_id), INDEX IDX_50016259A76ED395 (user_id), PRIMARY KEY (fichier_id, user_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE fichier ADD CONSTRAINT FK_9B76551F76C50E4A FOREIGN KEY (proprietaire_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE fichier_partage ADD CONSTRAINT FK_50016259F915CFE FOREIGN KEY (fichier_id) REFERENCES fichier (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE fichier_partage ADD CONSTRAINT FK_50016259A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE fichier_partage');
        $this->addSql('DROP TABLE fichier');
    }
}
