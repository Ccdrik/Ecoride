<?php
// src/Document/Avis.php
namespace App\Document;

use Doctrine\ODM\MongoDB\Mapping\Attributes as ODM;

#[ODM\Document(collection: 'avis')]
#[ODM\Indexes([
    new ODM\Index(keys: ['chauffeurId' => 1]),
    new ODM\Index(keys: ['trajetId' => 1]),
    new ODM\Index(keys: ['createdAt' => -1]),
])]
class Avis
{
    #[ODM\Id]
    private string $id;

    // Liens vers SQL (stockés en string)
    #[ODM\Field(type: 'string')]
    private string $trajetId;

    #[ODM\Field(type: 'string')]
    private string $chauffeurId;

    #[ODM\Field(type: 'string')]
    private string $passagerId;

    // Contenu
    #[ODM\Field(type: 'int')]
    private int $note; // 1..5

    #[ODM\Field(type: 'string', nullable: true)]
    private ?string $commentaire = null;

    // Modération / visibilité
    #[ODM\Field(type: 'bool')]
    private bool $visible = true;

    // Dates
    #[ODM\Field(type: 'date_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ODM\Field(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct(
        string $trajetId,
        string $chauffeurId,
        string $passagerId,
        int $note,
        ?string $commentaire = null
    ) {
        $this->trajetId = $trajetId;
        $this->chauffeurId = $chauffeurId;
        $this->passagerId = $passagerId;
        $this->setNote($note);
        $this->commentaire = $commentaire;
        $this->createdAt = new \DateTimeImmutable();
        $this->visible = true;
    }

    // Getters/Setters
    public function getId(): string { return $this->id; }
    public function getTrajetId(): string { return $this->trajetId; }
    public function getChauffeurId(): string { return $this->chauffeurId; }
    public function getPassagerId(): string { return $this->passagerId; }
    public function getNote(): int { return $this->note; }
    public function getCommentaire(): ?string { return $this->commentaire; }
    public function isVisible(): bool { return $this->visible; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function setNote(int $n): void {
        if ($n < 1 || $n > 5) throw new \InvalidArgumentException('Note doit être entre 1 et 5.');
        $this->note = $n;
    }
    public function setCommentaire(?string $c): void { $this->commentaire = $c; $this->updatedAt = new \DateTimeImmutable(); }
    public function setVisible(bool $v): void { $this->visible = $v; $this->updatedAt = new \DateTimeImmutable(); }
}
