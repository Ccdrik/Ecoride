<?php

namespace App\Entity;

use App\Repository\VoitureRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: VoitureRepository::class)]
#[ORM\Table(name: 'voiture')]
#[UniqueEntity(fields: ['immatriculation'], message: 'Cette immatriculation existe déjà.')]
class Voiture
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type:"integer")]
    private ?int $id = null;

    #[ORM\Column(type:"string", length:100)]
    private string $marque;

    #[ORM\Column(type:"string", length:100)]
    private string $modele;

    // 🔒 unicité en base (non-null, car tu la renseignes dans tes fixtures)
    #[ORM\Column(type:"string", length:20, unique:true)]
    private string $immatriculation;

    #[ORM\Column(type:"string", length:50, nullable:true)]
    private ?string $couleur = null;

    // valeur par défaut pour éviter les null si non fournie par les fixtures
    #[ORM\Column(type:"string", length:20, options: ['default' => 'Essence'])]
    private string $energie = 'Essence';

    // peut être null si non fourni par les fixtures
    #[ORM\Column(type:"date", nullable:true)]
    private ?\DateTimeInterface $premiereImmat = null;

    // valeur par défaut si non fournie par les fixtures
    #[ORM\Column(type:"integer", options: ['default' => 4])]
    private int $places = 4;

    // Propriétaire — inverse : User#voitures
    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: "voitures")]
    #[ORM\JoinColumn(nullable:false, onDelete: 'CASCADE')]
    private ?User $proprietaire = null;

    // --- Getters / Setters ---
    public function getId(): ?int { return $this->id; }

    public function getMarque(): string { return $this->marque; }
    public function setMarque(string $marque): self { $this->marque = $marque; return $this; }

    public function getModele(): string { return $this->modele; }
    public function setModele(string $modele): self { $this->modele = $modele; return $this; }

    public function getImmatriculation(): string { return $this->immatriculation; }
    public function setImmatriculation(string $immatriculation): self { $this->immatriculation = $immatriculation; return $this; }

    public function getCouleur(): ?string { return $this->couleur; }
    public function setCouleur(?string $couleur): self { $this->couleur = $couleur; return $this; }

    public function getEnergie(): string { return $this->energie; }
    public function setEnergie(string $energie): self { $this->energie = $energie; return $this; }

    public function getPremiereImmat(): ?\DateTimeInterface { return $this->premiereImmat; }
    public function setPremiereImmat(?\DateTimeInterface $premiereImmat): self { $this->premiereImmat = $premiereImmat; return $this; }

    public function getPlaces(): int { return $this->places; }
    public function setPlaces(int $places): self { $this->places = $places; return $this; }

    public function getProprietaire(): ?User { return $this->proprietaire; }
    public function setProprietaire(?User $proprietaire): self { $this->proprietaire = $proprietaire; return $this; }
}
