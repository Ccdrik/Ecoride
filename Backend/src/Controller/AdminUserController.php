<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/admin', name: 'api_admin_')]
class AdminUserController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly EntityManagerInterface $em
    ) {}

    #[Route('/users', name: 'users', methods: ['GET'])]
    public function list(Request $req): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $page     = max(1, (int) $req->query->get('page', 1));
        $pageSize = min(100, max(1, (int) $req->query->get('pageSize', 10)));
        $search   = trim((string) $req->query->get('search', ''));

        $qb = $this->users->createQueryBuilder('u');

        if ($search !== '') {
            $qb->andWhere('u.email LIKE :q OR u.username LIKE :q')
               ->setParameter('q', '%'.$search.'%');
        }

        $qb->orderBy('u.id', 'DESC')
           ->setFirstResult(($page - 1) * $pageSize)
           ->setMaxResults($pageSize);

        $items = array_map(function (User $u) {
            return [
                'id'     => $u->getId(),
                'email'  => $u->getEmail(),
                'username' => method_exists($u, 'getUsername') ? $u->getUsername() : null,
                'roles'  => $u->getRoles(),
                'actif'  => method_exists($u, 'isActif') ? $u->isActif() : true, // adapte si champ différent (ex: enabled)
            ];
        }, $qb->getQuery()->getResult());

        return $this->json([
            'items' => $items,
            // tu peux ajouter 'total' si besoin plus tard
        ]);
    }

    #[Route('/users/{id}/suspend', name: 'suspend_user', methods: ['PATCH'])]
    public function suspend(int $id): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $u = $this->users->find($id);
        if (!$u) return $this->json(['message' => 'Utilisateur introuvable'], 404);

        // adapte selon ton entité (ex: setActif(false) / setEnabled(false))
        if (method_exists($u, 'setActif')) {
            $u->setActif(false);
        }
        $this->em->flush();

        return $this->json(['message' => 'Suspendu']);
    }

    #[Route('/users/{id}/activate', name: 'activate_user', methods: ['PATCH'])]
    public function activate(int $id): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $u = $this->users->find($id);
        if (!$u) return $this->json(['message' => 'Utilisateur introuvable'], 404);

        if (method_exists($u, 'setActif')) {
            $u->setActif(true);
        }
        $this->em->flush();

        return $this->json(['message' => 'Activé']);
    }
}
