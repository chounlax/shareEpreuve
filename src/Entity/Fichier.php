<?php

namespace App\Entity;

use App\Repository\FichierRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Un fichier envoyé par un utilisateur, qu'il peut partager avec d'autres.
 * Le contenu est sur le disque (voir FichierStorage), la base ne garde que ses informations.
 */
#[ORM\Entity(repositoryClass: FichierRepository::class)]
class Fichier
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $proprietaire;

    /** Nom d'origine, affiché et utilisé au téléchargement. */
    #[ORM\Column(length: 255)]
    private string $nomOriginal;

    /** Nom aléatoire sur le disque : impossible à deviner, aucun conflit. */
    #[ORM\Column(length: 64, unique: true)]
    private string $nomServeur;

    #[ORM\Column(length: 100)]
    private string $mimeType;

    /** Taille en octets. */
    #[ORM\Column]
    private int $taille;

    #[ORM\Column]
    private \DateTimeImmutable $dateEnvoi;

    /**
     * Utilisateurs autorisés à télécharger le fichier.
     *
     * @var Collection<int, User>
     */
    #[ORM\ManyToMany(targetEntity: User::class)]
    #[ORM\JoinTable(name: 'fichier_partage')]
    private Collection $partageAvec;

    public function __construct(User $proprietaire, string $nomOriginal, string $nomServeur, string $mimeType, int $taille)
    {
        $this->proprietaire = $proprietaire;
        $this->nomOriginal = $nomOriginal;
        $this->nomServeur = $nomServeur;
        $this->mimeType = $mimeType;
        $this->taille = $taille;
        $this->dateEnvoi = new \DateTimeImmutable();
        $this->partageAvec = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProprietaire(): User
    {
        return $this->proprietaire;
    }

    public function getNomOriginal(): string
    {
        return $this->nomOriginal;
    }

    public function getNomServeur(): string
    {
        return $this->nomServeur;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getTaille(): int
    {
        return $this->taille;
    }

    /** Taille lisible : 512 o, 34,5 Ko, 1,2 Mo. */
    public function getTailleLisible(): string
    {
        if ($this->taille < 1024) {
            return $this->taille . ' o';
        }
        if ($this->taille < 1024 * 1024) {
            return number_format($this->taille / 1024, 1, ',', ' ') . ' Ko';
        }

        return number_format($this->taille / 1024 / 1024, 1, ',', ' ') . ' Mo';
    }

    public function getDateEnvoi(): \DateTimeImmutable
    {
        return $this->dateEnvoi;
    }

    /**
     * @return Collection<int, User>
     */
    public function getPartageAvec(): Collection
    {
        return $this->partageAvec;
    }

    public function estPartageAvec(User $user): bool
    {
        return $this->partageAvec->contains($user);
    }

    public function partagerAvec(User $user): static
    {
        if (!$this->estPartageAvec($user)) {
            $this->partageAvec->add($user);
        }

        return $this;
    }

    public function retirerPartage(User $user): static
    {
        $this->partageAvec->removeElement($user);

        return $this;
    }
}
