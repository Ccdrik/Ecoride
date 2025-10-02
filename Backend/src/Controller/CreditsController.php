<?php

namespace App\Controller;

use App\Entity\CreditTransaction;
use App\Entity\User;
use App\Service\CreditsService; 
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api', name: 'api_')]
class CreditsController extends AbstractController
{
    public function __construct(
        private readonly CreditsService $credits,
        private readonly EntityManagerInterface $em
    ) {}

    // ➕ Créditer
    #[Route('/credits/add', name: 'credits_add', methods: ['POST'])]
    public function addCredits(Request $req): JsonResponse
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        /** @var User $user */
        $user = $this->getUser();

        $payload = json_decode($req->getContent() ?: '{}', true);
        $amount  = (int)($payload['amount'] ?? 0);
        $source  = (string)($payload['source'] ?? 'achat');

        try {
            $this->credits->deposit($user, $amount, $source);
        } catch (\Throwable $e) {
            return $this->json(['message' => $e->getMessage()], 400);
        }

        return $this->json(['message' => 'Crédits ajoutés', 'credits' => $user->getCredits()], 201);
    }

    // ➖ Débiter (❗️c’était manquant)
    #[Route('/credits/debit', name: 'credits_debit', methods: ['POST'])]
    public function debitCredits(Request $req): JsonResponse
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        /** @var User $user */
        $user = $this->getUser();

        $payload = json_decode($req->getContent() ?: '{}', true);
        $amount  = (int)($payload['amount'] ?? 0);
        $source  = (string)($payload['source'] ?? 'reservation');

        try {
            $this->credits->debit($user, $amount, $source);
        } catch (\Throwable $e) {
            return $this->json(['message' => $e->getMessage()], 400);
        }

        return $this->json(['message' => 'Crédits débités', 'credits' => $user->getCredits()], 201);
    }

    // 📜 Historique
    #[Route('/credits/history', name: 'credits_history', methods: ['GET'])]
    public function history(): JsonResponse
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        /** @var User $user */
        $user = $this->getUser();

        $rows = $this->em->getRepository(CreditTransaction::class)
            ->findBy(['user' => $user], ['createdAt' => 'DESC'], 50);

        $items = array_map(static function (CreditTransaction $t) {
            return [
                'amount'    => $t->getAmount(),
                'type'      => $t->getType(),
                'source'    => $t->getSource(),
                'createdAt' => $t->getCreatedAt()->format('Y-m-d H:i'),
            ];
        }, $rows);

        return $this->json(['credits' => $user->getCredits(), 'items' => $items]);
    }

    // ⚙️ Admin: ajuster le solde d’un utilisateur
    #[Route('/admin/credits/adjust', name: 'admin_credits_adjust', methods: ['POST'])]
    public function adminAdjust(Request $req): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $payload = json_decode($req->getContent() ?: '{}', true);
        $userId  = (int)($payload['userId'] ?? 0);
        $delta   = (int)($payload['amount'] ?? 0);
        $source  = (string)($payload['source'] ?? 'admin');

        if ($userId <= 0 || $delta === 0) {
            return $this->json(['message' => 'Paramètres invalides'], 400);
        }

        $user = $this->em->getRepository(User::class)->find($userId);
        if (!$user) {
            return $this->json(['message' => 'Utilisateur introuvable'], 404);
        }

        try {
            $this->credits->adjust($user, $delta, $source);
        } catch (\Throwable $e) {
            return $this->json(['message' => $e->getMessage()], 400);
        }

        return $this->json(['message' => 'OK', 'credits' => $user->getCredits()]);
    }
}
