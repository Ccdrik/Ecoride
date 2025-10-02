<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AuthController extends AbstractController
{

    #[Route('/api/signin', name: 'api_signin', methods: ['POST'])]
public function signinBouchon(): JsonResponse
{
    return new JsonResponse([
        'error' => 'Cette route devrait être interceptée par le firewall json_login'
    ], 400);
}


    #[Route('/api/signup', name: 'api_signup', methods: ['POST'])]
    public function signup(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher,
        ValidatorInterface $validator,
        JWTTokenManagerInterface $jwt
    ): JsonResponse {
        // 🔹 Récupération du JSON
        $data = json_decode($request->getContent(), true) ?? [];

        // 🔹 Champs attendus
        $nom      = trim((string)($data['nom'] ?? ''));
        $prenom   = trim((string)($data['prenom'] ?? ''));
        $pseudo   = trim((string)($data['pseudo'] ?? ''));
        $email    = trim((string)($data['email'] ?? ''));
        $password = (string)($data['password'] ?? '');
        $roles    = $data['roles'] ?? [];

        // 🔹 Validation basique
        if ($nom === '' || $prenom === '' || $pseudo === '' || $email === '' || $password === '' || !is_array($roles) || empty($roles)) {
            return new JsonResponse(['error' => 'Tous les champs sont requis'], 400);
        }

        // 🔹 Normalisation des rôles (accepte divers formats)
        $roles = $this->normalizeRoles($roles);
        if (empty($roles)) {
            return new JsonResponse(['error' => 'Rôles invalides'], 400);
        }

        // 🔹 Unicité email / pseudo
        if ($em->getRepository(User::class)->findOneBy(['email' => $email])) {
            return new JsonResponse(['error' => 'Email déjà utilisé'], 400);
        }
        if ($em->getRepository(User::class)->findOneBy(['pseudo' => $pseudo])) {
            return new JsonResponse(['error' => 'Pseudo déjà utilisé'], 400);
        }

        // 🔹 Création utilisateur
        $user = new User();
        $user->setNom($nom);
        $user->setPrenom($prenom);
        $user->setPseudo($pseudo);
        $user->setEmail($email);
        $user->setRoles($roles);

        // On pose d’abord le mot de passe en clair pour laisser jouer d’éventuelles contraintes de validation,
        // puis on remplace par le hash après validation.
        $user->setPassword($password);

        // 🔹 Validation entité
        $errors = $validator->validate($user);
        if (count($errors) > 0) {
            $messages = [];
            foreach ($errors as $error) {
                $messages[] = $error->getMessage();
            }
            return new JsonResponse(['errors' => $messages], 400);
        }

        // 🔹 Hash
        $user->setPassword($hasher->hashPassword($user, $password));

        // (Optionnel) crédits initiaux si ton entité les gère
        // if (method_exists($user, 'setCredits')) { $user->setCredits(20); }

        $em->persist($user);
        $em->flush();

        // 🔹 Token immédiat après inscription
        $token = $jwt->create($user);

        return new JsonResponse([
            'message' => 'Utilisateur créé',
            'id'      => $user->getId(),
            'token'   => $token,
        ], 201);
    }

    #[Route('/api/check-email/{email}', name: 'api_check_email', methods: ['GET'])]
    public function checkEmail(string $email, EntityManagerInterface $em): JsonResponse
    {
        $exists = (bool) $em->getRepository(User::class)->findOneBy(['email' => $email]);
        return new JsonResponse(['exists' => $exists]);
    }

    #[Route('/api/me', name: 'api_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return new JsonResponse(['error' => 'Non authentifié'], 401);
        }

        return new JsonResponse([
            'id'     => $user->getId(),
            'email'  => $user->getEmail(),
            'pseudo' => method_exists($user, 'getPseudo') ? $user->getPseudo() : null,
            'roles'  => $user->getRoles(),
            // 'credits' => method_exists($user, 'getCredits') ? $user->getCredits() : null,
        ]);
    }

    /**
     * Normalise un tableau de rôles provenant du front.
     * - Accepte : "passager", "chauffeur", "employe", "admin"
     * - Accepte : "ROLE_PASSAGER", "ROLE_CHAUFFEUR", "ROLE_EMPLOYE", "ROLE_EMPLOYEE", "ROLE_ADMIN"
     * - Retourne uniquement des rôles backend valides.
     */
    private function normalizeRoles(array $roles): array
    {
        $normalized = [];

        foreach ($roles as $r) {
            $r = strtoupper(trim((string) $r));
            // formats textuels → ROLE_*
            $mapText = [
                'PASSAGER'  => 'ROLE_PASSAGER',
                'CHAUFFEUR' => 'ROLE_CHAUFFEUR',
                'EMPLOYE'   => 'ROLE_EMPLOYE',
                'EMPLOYEE'  => 'ROLE_EMPLOYE', // tolère EMPLOYEE → EMPLOYE
                'ADMIN'     => 'ROLE_ADMIN',
            ];

            if (isset($mapText[$r])) {
                $normalized[] = $mapText[$r];
                continue;
            }

            // formats déjà ROLE_*
            if (str_starts_with($r, 'ROLE_')) {
                // tolère ROLE_EMPLOYEE en entrée
                if ($r === 'ROLE_EMPLOYEE') {
                    $r = 'ROLE_EMPLOYE';
                }
                $normalized[] = $r;
            }
        }

        // Ne conserver que ceux autorisés
        $allowed = ['ROLE_PASSAGER', 'ROLE_CHAUFFEUR', 'ROLE_EMPLOYE', 'ROLE_ADMIN'];
        $normalized = array_values(array_unique(array_intersect($normalized, $allowed)));

        return $normalized;
    }
}
