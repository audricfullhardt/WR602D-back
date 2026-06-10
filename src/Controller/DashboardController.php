<?php

namespace App\Controller;

use App\Repository\ScoreRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/dashboard')]
class DashboardController extends AbstractController
{
    #[Route('/stats', name: 'app_dashboard_stats', methods: ['GET'])]
    public function stats(ScoreRepository $scoreRepository, UserRepository $userRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->json([
            'totalGames' => $scoreRepository->countGames(),
            'totalUsers' => $userRepository->countUsers(),
            'bestScoresPerHole' => $scoreRepository->findBestScoresPerHole(),
        ]);
    }

    #[Route('/games/count', name: 'app_dashboard_games_count', methods: ['GET'])]
    public function gamesCount(ScoreRepository $scoreRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->json(['totalGames' => $scoreRepository->countGames()]);
    }

    #[Route('/best-scores', name: 'app_dashboard_best_scores', methods: ['GET'])]
    public function bestScores(ScoreRepository $scoreRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->json($scoreRepository->findBestScoresPerHole());
    }

    #[Route('/users/count', name: 'app_dashboard_users_count', methods: ['GET'])]
    public function usersCount(UserRepository $userRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->json(['totalUsers' => $userRepository->countUsers()]);
    }
}
