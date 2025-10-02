<?php

namespace App\Controller;

use App\Document\Avis;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/avis')]
class AvisController extends AbstractController
{
    public function __construct(private DocumentManager $dm) {}

    /** Créer un avis (ROLE_PASSAGER) */
    #[Route('', name: 'avis_create', methods: ['POST'])]
    #[IsGranted('ROLE_PASSAGER')]
    public function create(Request $req): JsonResponse
    {
        $data = json_decode($req->getContent(), true) ?? [];

        foreach (['trajetId', 'chauffeurId', 'note'] as $f) {
            if (empty($data[$f])) {
                return $this->json(['error' => "Champ manquant: $f"], Response::HTTP_BAD_REQUEST);
            }
        }

        $note = (int) $data['note'];
        if ($note < 1 || $note > 5) {
            return $this->json(['error' => 'note doit être entre 1 et 5'], Response::HTTP_BAD_REQUEST);
        }

        $user = $this->getUser();
        if (!$user) {
            return $this->json(['error' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
        }

        // TODO (optionnel) : vérifier que $user a une réservation terminée pour ce trajet
        $avis = new Avis(
            trajetId:     (string) $data['trajetId'],
            chauffeurId:  (string) $data['chauffeurId'],
            passagerId:   (string) $user->getId(),
            note:         $note,
            commentaire:  $data['commentaire'] ?? null
        );

        $this->dm->persist($avis);
        $this->dm->flush();

        return $this->json(['id' => $avis->getId(), 'message' => 'Avis créé'], Response::HTTP_CREATED);
    }

    /** Lister les avis publiés d’un chauffeur */
    #[Route('/chauffeur/{chauffeurId}', name: 'avis_by_chauffeur', methods: ['GET'])]
    public function byChauffeur(string $chauffeurId): JsonResponse
    {
        $avis = $this->dm->getRepository(Avis::class)->findBy(
            ['chauffeurId' => $chauffeurId, 'statut' => 'publie'],
            ['createdAt' => 'DESC'],
            100
        );

        return $this->json(array_map(fn(Avis $a) => [
            'id'          => $a->getId(),
            'trajetId'    => $a->getTrajetId(),
            'passagerId'  => $a->getPassagerId(),
            'note'        => $a->getNote(),
            'commentaire' => $a->getCommentaire(),
            'createdAt'   => $a->getCreatedAt()->format(DATE_ATOM),
        ], $avis));
    }

    /** Lister les avis publiés d’un trajet */
    #[Route('/trajet/{trajetId}', name: 'avis_by_trajet', methods: ['GET'])]
    public function byTrajet(string $trajetId): JsonResponse
    {
        $avis = $this->dm->getRepository(Avis::class)->findBy(
            ['trajetId' => $trajetId, 'statut' => 'publie'],
            ['createdAt' => 'DESC'],
            100
        );

        return $this->json(array_map(fn(Avis $a) => [
            'id'          => $a->getId(),
            'chauffeurId' => $a->getChauffeurId(),
            'passagerId'  => $a->getPassagerId(),
            'note'        => $a->getNote(),
            'commentaire' => $a->getCommentaire(),
            'createdAt'   => $a->getCreatedAt()->format(DATE_ATOM),
        ], $avis));
    }

    /** Moyenne des notes d’un chauffeur (aggregation Mongo) */
    #[Route('/moyenne/chauffeur/{chauffeurId}', name: 'avis_avg_chauffeur', methods: ['GET'])]
    public function moyenneChauffeur(string $chauffeurId): JsonResponse
    {
        $pipeline = [
            ['$match' => ['chauffeurId' => $chauffeurId, 'statut' => 'publie']],
            ['$group' => ['_id' => '$chauffeurId', 'moyenne' => ['$avg' => '$note'], 'count' => ['$sum' => 1]]],
        ];

        $cursor = $this->dm->getDocumentCollection(Avis::class)->aggregate($pipeline);
        $result = iterator_to_array($cursor);

        if (!$result) {
            return $this->json(['moyenne' => null, 'count' => 0]);
        }

        return $this->json([
            'moyenne' => round((float) $result[0]['moyenne'], 2),
            'count'   => (int) $result[0]['count'],
        ]);
    }

    /** Modérer un avis (ROLE_EMPLOYE) : publie|masque|signale */
    #[Route('/{id}/statut', name: 'avis_moderate', methods: ['PATCH'])]
    #[IsGranted('ROLE_EMPLOYE')]
    public function moderer(string $id, Request $req): JsonResponse
    {
        $data = json_decode($req->getContent(), true) ?? [];
        $statut = $data['statut'] ?? null;

        $avis = $this->dm->getRepository(Avis::class)->find($id);
        if (!$avis) {
            return $this->json(['error' => 'Avis introuvable'], Response::HTTP_NOT_FOUND);
        }

        $avis->setStatut((string) $statut);
        $this->dm->flush();

        return $this->json(['message' => 'Statut mis à jour']);
    }
}
