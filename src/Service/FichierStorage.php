<?php

namespace App\Service;

use App\Entity\Fichier;
use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Range les fichiers envoyés sur le disque, hors de public/ :
 * on ne peut les obtenir qu'en passant par le contrôleur, qui vérifie les droits.
 */
class FichierStorage
{
    /** Extension autorisée => type MIME enregistré et envoyé au téléchargement. */
    public const TYPES = [
        'pdf' => 'application/pdf',
        'txt' => 'text/plain',
        'csv' => 'text/csv',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'zip' => 'application/zip',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'odt' => 'application/vnd.oasis.opendocument.text',
        'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
        'odp' => 'application/vnd.oasis.opendocument.presentation',
    ];

    /** Ces formats sont des archives zip : le contenu peut être détecté comme tel. */
    private const BUREAUTIQUE = ['docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp'];

    public function __construct(
        #[Autowire('%fichiers_directory%')]
        private readonly string $dossier,
    ) {
    }

    /**
     * Vérifie l'extension ET le contenu réel : un .exe renommé en .pdf est refusé.
     */
    public function estAutorise(UploadedFile $upload): bool
    {
        $extension = $this->extension($upload);
        if (!isset(self::TYPES[$extension])) {
            return false;
        }

        $mimeReel = (string) (new \finfo(\FILEINFO_MIME_TYPE))->file($upload->getPathname());

        if (\in_array($extension, ['txt', 'csv'], true)) {
            return str_starts_with($mimeReel, 'text/') || 'application/csv' === $mimeReel;
        }
        if (\in_array($extension, self::BUREAUTIQUE, true)
            && \in_array($mimeReel, ['application/zip', 'application/octet-stream'], true)) {
            return true;
        }

        return $mimeReel === self::TYPES[$extension];
    }

    /** Déplace le fichier envoyé dans le dossier de stockage et crée l'entité. */
    public function enregistrer(UploadedFile $upload, User $proprietaire): Fichier
    {
        // à lire avant move() : ensuite le fichier temporaire n'existe plus
        $nomOriginal = $upload->getClientOriginalName();
        $mimeType = self::TYPES[$this->extension($upload)];
        $taille = (int) $upload->getSize();
        $nomServeur = bin2hex(random_bytes(32));

        $upload->move($this->dossier, $nomServeur);

        return new Fichier($proprietaire, $nomOriginal, $nomServeur, $mimeType, $taille);
    }

    public function chemin(Fichier $fichier): string
    {
        return $this->dossier . '/' . $fichier->getNomServeur();
    }

    public function supprimer(Fichier $fichier): void
    {
        $chemin = $this->chemin($fichier);
        if (is_file($chemin)) {
            unlink($chemin);
        }
    }

    private function extension(UploadedFile $upload): string
    {
        return strtolower($upload->getClientOriginalExtension());
    }
}
