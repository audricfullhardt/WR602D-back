<?php

namespace App\Controller;

use App\Entity\Score;
use App\Service\Score\ScoreSharer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ScoreController extends AbstractController
{
    #[Route('/scores/{id}/share', name: 'app_score_share', methods: ['POST'])]
    public function share(Score $score, ScoreSharer $scoreSharer): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $shareToken = $scoreSharer->share($score);

        return $this->json([
            'id' => $shareToken->getId(),
            'token' => $shareToken->getToken(),
            'scoreId' => $score->getId(),
            'createdAt' => $shareToken->getCreatedAt()?->format(\DateTimeInterface::ATOM),
            'expiresAt' => $shareToken->getExpiresAt()?->format(\DateTimeInterface::ATOM),
        ], Response::HTTP_CREATED);
    }
}
