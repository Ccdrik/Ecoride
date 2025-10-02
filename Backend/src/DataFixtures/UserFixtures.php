<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher) {}

    public function load(ObjectManager $manager): void
    {
        // === 2 Admins ===
        for ($i = 1; $i <= 2; $i++) {
            $u = (new User())
                ->setNom("Admin$i")
                ->setPrenom("AdminPrenom$i")
                ->setEmail("admin$i@mail.test")
                ->setPseudo("Admin$i")
                ->setRoles(["ROLE_ADMIN"]);
            $u->setPassword($this->hasher->hashPassword($u, "Admin{$i}Aa!"));
            $manager->persist($u);
        }

        // === 2 Employés ===
        for ($i = 1; $i <= 2; $i++) {
            $u = (new User())
                ->setNom("Employe$i")
                ->setPrenom("EmployePrenom$i")
                ->setEmail("employe$i@mail.test")
                ->setPseudo("Employe$i")
                ->setRoles(["ROLE_EMPLOYE"]);
            $u->setPassword($this->hasher->hashPassword($u, "Employe{$i}Aa!"));
            $manager->persist($u);
        }

        // === 5 Chauffeurs ===
        for ($i = 1; $i <= 5; $i++) {
            $u = (new User())
                ->setNom("Chauffeur$i")
                ->setPrenom("ChauffeurPrenom$i")
                ->setEmail("chauffeur$i@mail.test")
                ->setPseudo("Chauffeur$i")
                ->setRoles(["ROLE_CHAUFFEUR"]);
            $u->setPassword($this->hasher->hashPassword($u, "Chauffeur{$i}Aa!"));
            $manager->persist($u);
        }

        // === 5 Passagers ===
        for ($i = 1; $i <= 5; $i++) {
            $u = (new User())
                ->setNom("Passager$i")
                ->setPrenom("PassagerPrenom$i")
                ->setEmail("passager$i@mail.test")
                ->setPseudo("Passager$i")
                ->setRoles(["ROLE_PASSAGER"]);
            $u->setPassword($this->hasher->hashPassword($u, "Passager{$i}Aa!"));
            $manager->persist($u);
        }

        $manager->flush();
    }
}
