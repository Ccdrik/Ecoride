<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\Voiture;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class VoitureFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public function load(ObjectManager $manager): void
    {
        // On récupère tous les users puis on filtre ceux qui ont ROLE_CHAUFFEUR
        $allUsers = $manager->getRepository(User::class)->findAll();
        $chauffeurs = array_values(array_filter($allUsers, function (User $u) {
            return in_array('ROLE_CHAUFFEUR', $u->getRoles(), true);
        }));

        $marques = [
            ['Renault', 'Clio'], ['Peugeot', '208'], ['Citroën', 'C3'], ['Dacia', 'Sandero'],
            ['Toyota', 'Yaris'], ['Volkswagen', 'Polo'], ['Ford', 'Fiesta'], ['Opel', 'Corsa'],
        ];

        $i = 0;
        foreach ($chauffeurs as $c) {
            $m = $marques[$i % count($marques)];
            $v = (new Voiture())
                ->setMarque($m[0])
                ->setModele($m[1])
                ->setImmatriculation(sprintf('AA-%03d-AA', $i + 1))
                ->setCouleur('Gris')
                ->setEnergie('Essence')
                ->setPlaces(4);

            // Relation propriétaire selon ton entité
            if (method_exists($v, 'setProprietaire')) {
                $v->setProprietaire($c);
            } elseif (method_exists($v, 'setChauffeur')) {
                $v->setChauffeur($c);
            } elseif (method_exists($v, 'setUser')) {
                $v->setUser($c);
            }

            $manager->persist($v);
            $i++;
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class];
    }

    public static function getGroups(): array
    {
        return ['core'];
    }
}
