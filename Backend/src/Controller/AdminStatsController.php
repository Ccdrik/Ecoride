<?php

namespace App\Controller;

use App\Controller\AdminStatsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/admin', name: 'api_admin_')]
class AdminStatsController extends AbstractController
{
    public function __construct(private readonly AdminStatsService $stats) {}

    #[Route('/stats', name: 'stats', methods: ['GET'])]
    public function stats(): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->json([
            'trajets' => [
                'perDayLast7' => $this->stats->trajetsPerDayLast7(),
                'byStatus'    => $this->stats->trajetsByDerivedStatus(),
            ],
            'reservationsByStatus' => $this->stats->reservationsByDerivedStatus(),
            'users' => $this->stats->usersCounts(),
        ]);
    }
}
