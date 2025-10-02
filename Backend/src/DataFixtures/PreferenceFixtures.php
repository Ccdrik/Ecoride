<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\Preference;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class PreferenceFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public function load(ObjectManager $manager): void
    {
        $userRepo = $manager->getRepository(User::class);
        $maybe = static fn(): bool => (bool) random_int(0, 1);

        // Préférences pour 10 passagers (passager1..10)
        for ($i = 1; $i <= 10; $i++) {
            /** @var User|null $user */
            $user = $userRepo->findOneBy(['email' => "passager{$i}@ecoride.local"]);
            if (!$user) {
                // Si l'utilisateur n'existe pas (fixtures partielles), on saute
                continue;
            }

            $pref = (new Preference())
                ->setUtilisateur($user)       // ✅ ton entité utilise bien "utilisateur"
                ->setMusique($maybe())
                ->setAnimaux($maybe())
                ->setClimatisation($maybe())
                ->setDiscussion($maybe())
                ->setBagages($maybe())
                ->setAutres($maybe() ? "Préférence {$i}" : null);

            $manager->persist($pref);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class];
    }

    public static function getGroups(): array
    {
        // Je te laisse ce groupe en "extra" pour charger après le core si tu veux
        return ['extra'];
    }
}
