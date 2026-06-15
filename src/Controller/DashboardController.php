<?php

namespace App\Controller;

use App\Repository\ScoreRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

#[Route('/dashboard')]
class DashboardController extends AbstractController
{
    #[Route('', name: 'app_dashboard_index', methods: ['GET'])]
    public function index(ScoreRepository $scoreRepository, UserRepository $userRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $gamesPerHole = $scoreRepository->countGamesPerHole();

        return $this->render('dashboard/index.html.twig', [
            'totalGames' => $scoreRepository->countGames(),
            'totalUsers' => $userRepository->countUsers(),
            'bestScores' => $scoreRepository->findBestScoresPerHoleWithPlayer(),
            'gamesPerHole' => $gamesPerHole,
            'chartLabels' => array_map(static fn (array $row): int => (int) $row['holeNumber'], $gamesPerHole),
            'chartValues' => array_map(static fn (array $row): int => (int) $row['gamesCount'], $gamesPerHole),
        ]);
    }

    #[Route('/login', name: 'app_dashboard_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_dashboard_index');
        }

        return $this->render('dashboard/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/logout', name: 'app_dashboard_logout', methods: ['GET'])]
    public function logout(): never
    {
        throw new \LogicException('Cette route est interceptée par la clé "logout" du firewall.');
    }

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
