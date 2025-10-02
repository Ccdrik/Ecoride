<?php

namespace App\DataFixtures;

use App\Entity\Reservation;
use App\Entity\Trajet;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class ReservationFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public function load(ObjectManager $manager): void
    {
        $allUsers = $manager->getRepository(User::class)->findAll();
        $passagers = array_values(array_filter($allUsers, fn(User $u) => in_array('ROLE_PASSAGER', $u->getRoles(), true)));

        $trajets = $manager->getRepository(Trajet::class)->findAll();
        if (!$trajets) return;

        // On crée jusqu'à 5 réservations : chaque passager réserve 1 place sur un trajet différent
        $count = min(5, count($passagers), count($trajets));
        for ($i = 0; $i < $count; $i++) {
            /** @var User $p */
            $p = $passagers[$i];
            /** @var Trajet $t */
            $t = $trajets[$i];

            $r = (new Reservation())
                ->setPassager($p)
                ->setTrajet($t)
                ->setNbPlacesReservees(1);

            // Si tu as d'autres champs NOT NULL, ajoute-les ici, ex:
            // if (method_exists($r, 'setStatut')) $r->setStatut('en_attente');

            $manager->persist($r);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class, TrajetFixtures::class];
    }

    public static function getGroups(): array
    {
        return ['core'];
    }
}
