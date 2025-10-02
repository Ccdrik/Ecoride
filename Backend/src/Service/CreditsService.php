<?php
namespace App\Service;

use App\Entity\CreditTransaction;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final class CreditsService
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    /** Créditer le compte */
    public function deposit(User $user, int $amount, string $source = 'achat'): void
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Montant invalide');
        }
        $user->addCredits($amount);
        $this->log($user, $amount, 'credit', $source);
        $this->em->flush();
    }

    /** Débiter le compte */
    public function debit(User $user, int $amount, string $source = 'reservation'): void
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Montant invalide');
        }
        if ($user->getCredits() < $amount) {
            throw new \RuntimeException('Solde insuffisant');
        }
        $user->addCredits(-$amount);
        $this->log($user, -$amount, 'debit', $source);
        $this->em->flush();
    }

    /** Ajuster (positif ou négatif) */
    public function adjust(User $user, int $delta, string $source = 'admin'): void
    {
        if ($delta === 0) return;
        $user->addCredits($delta);
        $this->log($user, $delta, 'adjust', $source);
        $this->em->flush();
    }

    /** Reversement chauffeur (crédit simple) */
    public function creditDriver(User $driver, int $amount, string $source = 'reversement'): void
    {
        if ($amount <= 0) return;
        $driver->addCredits($amount);
        $this->log($driver, $amount, 'transfer_in', $source);
        $this->em->flush();
    }

    private function log(User $user, int $amount, string $type, string $source): void
    {
        $tx = (new CreditTransaction())
            ->setUser($user)
            ->setAmount($amount)
            ->setType($type)
            ->setSource($source);
        $this->em->persist($tx);
    }
}
