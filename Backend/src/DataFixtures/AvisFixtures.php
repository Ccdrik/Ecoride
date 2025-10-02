<?php
// src/DataFixtures/AvisFixtures.php
namespace App\DataFixtures;

use App\Document\Avis;
use App\Entity\Trajet;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface; // <-- IMPORTANT
use Doctrine\ODM\MongoDB\DocumentManager;                 // <-- IMPORTANT
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectManager;

final class AvisFixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(private EntityManagerInterface $em) {}

    /** @param DocumentManager $manager */
    public function load(ObjectManager $manager): void
    {
        $trajets = $this->em->getRepository(Trajet::class)->findAll();
        if (!$trajets) return;

        $users = $this->em->getRepository(User::class)->findAll();
        $passagers = array_values(array_filter($users, fn(User $u) => in_array('ROLE_PASSAGER', $u->getRoles(), true)));

        $comments = [null,'Très bon trajet, chauffeur sympa.','Ponctuel et conduite fluide.','Voiture propre, à recommander.','Un peu de retard au départ mais OK.'];

        foreach ($trajets as $t) {
            $chauffeur = method_exists($t, 'getChauffeur') ? $t->getChauffeur() : null;
            if (!$chauffeur instanceof User) continue;

            $n = min(\count($passagers), 3);
            $used = [];
            for ($i = 0; $i < $n; $i++) {
                $p = $passagers[array_rand($passagers)];
                if (isset($used[$p->getId()])) continue;
                $used[$p->getId()] = true;

                $avis = new Avis(
                    (string)$t->getId(),
                    (string)$chauffeur->getId(),
                    (string)$p->getId(),
                    random_int(3, 5),
                    $comments[array_rand($comments)]
                );
                $manager->persist($avis);
            }
        }
        $manager->flush();
    }

    /** @return string[] */
    public static function getGroups(): array
    {
        return ['nosql']; // <-- IMPORTANT (statique)
    }
}
