<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;

final class AdminStatsService
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    /**
     * Trajets par jour (7 derniers jours, aujourd'hui inclus)
     * Basé sur Trajet::dateDepart (colonne SQL : date_depart).
     * Regroupement fait en PHP (pas de fonction SQL spécifique).
     */
    public function trajetsPerDayLast7(): array
    {
        $today = new \DateTimeImmutable('today');   // 00:00:00 aujourd'hui
        $start = $today->modify('-6 days');         // J-6 -> J (7 jours)

        $rows = $this->em->createQueryBuilder()
            ->select('t.id, t.dateDepart')
            ->from('App\Entity\Trajet', 't')
            ->where('t.dateDepart >= :start AND t.dateDepart < :end')
            ->setParameter('start', $start->setTime(0, 0))
            ->setParameter('end', $today->modify('+1 day')->setTime(0, 0))
            ->orderBy('t.dateDepart', 'ASC')
            ->getQuery()->getArrayResult();

        // index: Y-m-d => count
        $map = [];
        foreach ($rows as $r) {
            /** @var \DateTimeInterface $d */
            $d = $r['dateDepart'];
            $k = $d instanceof \DateTimeInterface ? $d->format('Y-m-d') : (string) $d;
            $map[$k] = ($map[$k] ?? 0) + 1;
        }

        $labels = [];
        $values = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $start->modify("+$i days")->format('Y-m-d');
            $labels[] = $day;
            $values[] = $map[$day] ?? 0;
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * Trajets par "statut" dérivé (pas de colonne statut en BDD) :
     * - a_venir  : date_depart >= today ET actif = 1
     * - passes   : date_depart <  today
     * - inactifs : actif = 0
     */
    public function trajetsByDerivedStatus(): array
    {
        $today = new \DateTimeImmutable('today');

        // à venir (actifs seulement)
        $aVenir = (int) $this->em->createQueryBuilder()
            ->select('COUNT(t.id)')
            ->from('App\Entity\Trajet', 't')
            ->where('t.dateDepart >= :today AND t.actif = 1')
            ->setParameter('today', $today->setTime(0, 0))
            ->getQuery()->getSingleScalarResult();

        // passés (peu importe actif)
        $passes = (int) $this->em->createQueryBuilder()
            ->select('COUNT(t.id)')
            ->from('App\Entity\Trajet', 't')
            ->where('t.dateDepart < :today')
            ->setParameter('today', $today->setTime(0, 0))
            ->getQuery()->getSingleScalarResult();

        // inactifs (flag actif = 0)
        $inactifs = (int) $this->em->createQueryBuilder()
            ->select('COUNT(t.id)')
            ->from('App\Entity\Trajet', 't')
            ->where('t.actif = 0')
            ->getQuery()->getSingleScalarResult();

        return [
            'a_venir'  => $aVenir,
            'passes'   => $passes,
            'inactifs' => $inactifs,
        ];
    }

    /**
     * Réservations par "statut" dérivé (via le trajet lié) :
     * - a_venir : t.date_depart >= today
     * - passees : t.date_depart <  today
     * NB: la relation ManyToOne dans Reservation doit s'appeler "trajet".
     */
    public function reservationsByDerivedStatus(): array
    {
        $today = new \DateTimeImmutable('today');

        $aVenir = (int) $this->em->createQueryBuilder()
            ->select('COUNT(r.id)')
            ->from('App\Entity\Reservation', 'r')
            ->join('r.trajet', 't')
            ->where('t.dateDepart >= :today')
            ->setParameter('today', $today->setTime(0, 0))
            ->getQuery()->getSingleScalarResult();

        $passees = (int) $this->em->createQueryBuilder()
            ->select('COUNT(r.id)')
            ->from('App\Entity\Reservation', 'r')
            ->join('r.trajet', 't')
            ->where('t.dateDepart < :today')
            ->setParameter('today', $today->setTime(0, 0))
            ->getQuery()->getSingleScalarResult();

        return [
            'a_venir'  => $aVenir,
            'passees'  => $passees,
        ];
    }

    /**
     * Comptes: total + par rôle (lecture JSON `user.roles`).
     */
    public function usersCounts(): array
    {
        // total
        $total = (int) $this->em->createQueryBuilder()
            ->select('COUNT(u.id)')
            ->from('App\Entity\User', 'u')
            ->getQuery()->getSingleScalarResult();

        // par rôle : lire les JSON et compter en PHP
        $rows = $this->em->createQueryBuilder()
            ->select('u.roles AS roles')
            ->from('App\Entity\User', 'u')
            ->getQuery()->getScalarResult();

        $byRole = [
            'ROLE_PASSAGER'  => 0,
            'ROLE_CHAUFFEUR' => 0,
            'ROLE_EMPLOYE'   => 0,
            'ROLE_ADMIN'     => 0,
        ];

        foreach ($rows as $r) {
            $raw = $r['roles'] ?? '[]';
            $roles = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
            foreach ($byRole as $needle => $count) {
                if (in_array($needle, $roles, true)) {
                    $byRole[$needle]++;
                }
            }
        }

        return ['total' => $total, 'byRole' => $byRole];
    }
}
