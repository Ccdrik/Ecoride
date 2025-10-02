<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/api/admin', name: 'api_admin_')]
class AdminController extends AbstractController
{
    // --- Ping santé simple ---
    #[Route('/health', name: 'health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return $this->json(['status' => 'ok', 'service' => 'admin']);
    }

    // --- Liste des utilisateurs ---
    #[Route('/users', name: 'users', methods: ['GET'])]
    public function listUsers(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $pageSize = min(100, max(1, (int) $request->query->get('pageSize', 20)));
        $search = trim((string) $request->query->get('search', ''));

        $qb = $em->getRepository(User::class)->createQueryBuilder('u');

        if ($search !== '') {
            $qb->andWhere('u.email LIKE :s OR u.pseudo LIKE :s2 OR u.username LIKE :s3')
               ->setParameter('s', "%$search%")
               ->setParameter('s2', "%$search%")
               ->setParameter('s3', "%$search%");
        }

        $qb->orderBy('u.id', 'DESC')
           ->setFirstResult(($page - 1) * $pageSize)
           ->setMaxResults($pageSize);

        $users = $qb->getQuery()->getResult();

        $items = [];
        foreach ($users as $user) {
            $username = method_exists($user, 'getPseudo')
                ? $user->getPseudo()
                : (method_exists($user, 'getUsername') ? $user->getUsername() : $user->getEmail());

            $items[] = [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'username' => $username,
                'roles' => $user->getRoles(),
                'actif' => method_exists($user, 'isActif') ? (bool) $user->isActif() : true,
            ];
        }

        return $this->json([
            'page' => $page,
            'pageSize' => $pageSize,
            'items' => $items,
            'count' => count($items),
        ]);
    }

    // --- Suspendre un compte utilisateur ---
    #[Route('/users/{id}/suspend', name: 'suspend_user', methods: ['PATCH'])]
    public function suspendUser(User $user, EntityManagerInterface $em, Connection $conn): JsonResponse
    {
        // Empêcher l'auto-désactivation
        if ($this->getUser() instanceof User && $this->getUser()->getId() === $user->getId()) {
            return $this->json(['message' => "Vous ne pouvez pas désactiver votre propre compte."], 400);
        }

        // Empêcher de désactiver le dernier admin actif (MySQL)
        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            // NB: `user` est un mot réservé -> backticks
            $activeAdmins = (int) $conn->executeQuery("
                SELECT COUNT(*) FROM `user`
                WHERE JSON_CONTAINS(roles, '\"ROLE_ADMIN\"') = 1
                  AND (actif = 1 OR actif IS NULL)
            ")->fetchOne();

            if ($activeAdmins <= 1) {
                return $this->json(['message' => "Impossible de désactiver le dernier administrateur actif."], 409);
            }
        }

        if (method_exists($user, 'setActif')) {
            $user->setActif(false);
        }
        $em->flush();

        return $this->json(['message' => 'Utilisateur suspendu', 'userId' => $user->getId()]);
    }

    // --- Réactiver un compte utilisateur ---
    #[Route('/users/{id}/activate', name: 'activate_user', methods: ['PATCH'])]
    public function activateUser(User $user, EntityManagerInterface $em): JsonResponse
    {
        if (method_exists($user, 'setActif')) {
            $user->setActif(true);
        }
        $em->flush();

        return $this->json(['message' => 'Utilisateur activé', 'userId' => $user->getId()]);
    }

#[Route('/stats', name: 'stats', methods: ['GET'])]
public function stats(Connection $conn): JsonResponse
{
    // Helpers
    $hasColumn = function (string $table, string $column) use ($conn): bool {
        try {
            $sql = "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c";
            return (bool)$conn->fetchOne($sql, ['t' => $table, 'c' => $column]);
        } catch (\Throwable $e) { return false; }
    };

    $json = [
        'users' => ['total' => 0, 'byRole' => [
            'ROLE_PASSAGER' => 0, 'ROLE_CHAUFFEUR' => 0, 'ROLE_EMPLOYE' => 0, 'ROLE_ADMIN' => 0,
        ]],
        'trajets' => [
            'byStatus' => [],
            'perDayLast7' => ['labels' => [], 'values' => []],
        ],
        'reservationsByStatus' => [],
    ];

    // ====== USERS ======
    try {
        $json['users']['total'] = (int)$conn->fetchOne("SELECT COUNT(*) FROM `user`");
        foreach (['ROLE_PASSAGER','ROLE_CHAUFFEUR','ROLE_EMPLOYE','ROLE_ADMIN'] as $role) {
            $json['users']['byRole'][$role] = (int)$conn->fetchOne(
                "SELECT COUNT(*) FROM `user` WHERE JSON_CONTAINS(roles, :r) = 1",
                ['r' => json_encode($role)]
            );
        }
    } catch (\Throwable $e) {
        // on laisse les valeurs par défaut
    }

    // ====== TRAJETS : byStatus ======
    try {
        // Table + colonne statut probables
        $trajetTable = $hasColumn('trajet','id') ? 'trajet' : ($hasColumn('trajets','id') ? 'trajets' : null);
        if ($trajetTable) {
            $statutCol = $hasColumn($trajetTable,'statut') ? 'statut'
                       : ($hasColumn($trajetTable,'etat') ? 'etat'
                       : ($hasColumn($trajetTable,'status') ? 'status' : null));
            if ($statutCol) {
                $rows = $conn->fetchAllAssociative("
                    SELECT COALESCE($statutCol,'INCONNU') AS s, COUNT(*) AS c
                    FROM `$trajetTable`
                    GROUP BY s
                ");
                foreach ($rows as $r) {
                    $json['trajets']['byStatus'][(string)$r['s']] = (int)$r['c'];
                }
            }
        }
    } catch (\Throwable $e) { /* ignore */ }

    // ====== TRAJETS : perDayLast7 ======
    try {
        if (!empty($trajetTable)) {
            // colonne date probable : date_depart / dateDepart / created_at / date_creation
            $dateCol = null;
            foreach (['date_depart','dateDepart','created_at','date_creation'] as $col) {
                if ($hasColumn($trajetTable, $col)) { $dateCol = $col; break; }
            }
            if ($dateCol) {
                $perDay = $conn->fetchAllAssociative("
                    SELECT DATE(`$dateCol`) AS d, COUNT(*) AS c
                    FROM `$trajetTable`
                    WHERE `$dateCol` >= CURDATE() - INTERVAL 6 DAY
                    GROUP BY d
                    ORDER BY d ASC
                ");

                // Normaliser 7 jours
                $labels = []; $values = [];
                for ($i = 6; $i >= 0; $i--) {
                    $day = (new \DateTimeImmutable())->modify("-$i day")->format('Y-m-d');
                    $labels[] = $day;
                    $row = null;
                    foreach ($perDay as $r) { if ($r['d'] === $day) { $row = $r; break; } }
                    $values[] = $row ? (int)$row['c'] : 0;
                }
                $json['trajets']['perDayLast7'] = ['labels' => $labels, 'values' => $values];
            }
        }
    } catch (\Throwable $e) { /* ignore */ }

    // ====== RESERVATIONS : byStatus ======
    try {
        $resTable = $hasColumn('reservation','id') ? 'reservation' : ($hasColumn('reservations','id') ? 'reservations' : null);
        if ($resTable) {
            $resStatut = $hasColumn($resTable,'statut') ? 'statut'
                       : ($hasColumn($resTable,'etat') ? 'etat'
                       : ($hasColumn($resTable,'status') ? 'status' : null));
            if ($resStatut) {
                $rows = $conn->fetchAllAssociative("
                    SELECT COALESCE($resStatut,'INCONNU') AS s, COUNT(*) AS c
                    FROM `$resTable`
                    GROUP BY s
                ");
                foreach ($rows as $r) {
                    $json['reservationsByStatus'][(string)$r['s']] = (int)$r['c'];
                }
            }
        }
    } catch (\Throwable $e) { /* ignore */ }

    return $this->json($json);
}

}