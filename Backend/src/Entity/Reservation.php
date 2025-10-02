<?php

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
#[ORM\Table(name: 'reservation')]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Passager (inverse de User#reservations)
    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $passager = null;

    // Nombre de places réservées
    #[Groups(['reservation:read'])]
    #[ORM\Column(options: ['default' => 1])]
    #[Assert\NotNull]
    #[Assert\Positive(message: 'Le nombre de places réservées doit être > 0.')]
    private int $nbPlacesReservees = 1;

    // Trajet (inverse de Trajet#reservations)
    #[Groups(['reservation:read'])]
    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Trajet $trajet = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPassager(): ?User
    {
        return $this->passager;
    }

    public function setPassager(?User $passager): self
    {
        $this->passager = $passager;
        return $this;
    }

    public function getNbPlacesReservees(): int
    {
        return $this->nbPlacesReservees;
    }

    public function setNbPlacesReservees(int $nbPlacesReservees): self
    {
        $this->nbPlacesReservees = $nbPlacesReservees;
        return $this;
    }

    // ✅ alias utilisé par Trajet::getPlacesDisponibles()
    public function getPlaces(): int
    {
        return $this->nbPlacesReservees;
    }

    public function getTrajet(): ?Trajet
    {
        return $this->trajet;
    }

    public function setTrajet(?Trajet $trajet): self
    {
        $this->trajet = $trajet;
        return $this;
    }
}
