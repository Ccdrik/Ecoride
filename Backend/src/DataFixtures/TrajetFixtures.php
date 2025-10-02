<?php

namespace App\DataFixtures;

use App\Entity\Trajet;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class TrajetFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    private array $pairs = [
        ['Vichy', 'Clermont-Ferrand'],
        ['Clermont-Ferrand', 'Lyon'],
        ['Riom', 'Clermont-Ferrand'],
        ['Moulins', 'Clermont-Ferrand'],
        ['Thiers', 'Clermont-Ferrand'],
        ['Cournon-d’Auvergne', 'Clermont-Ferrand'],
        ['Chamalières', 'Clermont-Ferrand'],
        ['Gerzat', 'Clermont-Ferrand'],
        ['Mozac', 'Clermont-Ferrand'],
        ['Beaumont', 'Clermont-Ferrand'],
    ];

    public function load(ObjectManager $manager): void
    {
        $now = new \DateTimeImmutable();

        $all = $manager->getRepository(User::class)->findAll();
        $chauffeurs = array_values(array_filter($all, fn(User $u) => in_array('ROLE_CHAUFFEUR', $u->getRoles(), true)));

        $i = 0;
        foreach ($chauffeurs as $c) {
            [$vd, $va] = $this->pairs[$i % count($this->pairs)];
            $t = (new Trajet())
                ->setVilleDepart($vd)
                ->setVilleArrivee($va)
                ->setDateDepart($now->modify('+' . (($i % 5) + 1) . ' day')->setTime(8 + ($i % 3), 0))
                ->setNbPlaces( ($i % 3) + 2 ) // 2..4
                ->setPrix( 5 + ($i % 4) )     // 5..8
                ->setChauffeur($c);

            // Si tu as des flags NOT NULL :
            if (method_exists($t,'setEcologique')) $t->setEcologique(false);
            if (method_exists($t,'setActif')) $t->setActif(true);

            $manager->persist($t);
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
