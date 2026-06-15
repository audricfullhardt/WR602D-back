<?php

namespace App\Repository;

use App\Entity\Score;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Score>
 */
class ScoreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Score::class);
    }

    public function countGames(): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return array<int, array{holeNumber: int, bestStrokes: int}>
     */
    public function findBestScoresPerHole(): array
    {
        return $this->createQueryBuilder('s')
            ->select('s.holeNumber AS holeNumber', 'MIN(s.strokes) AS bestStrokes')
            ->groupBy('s.holeNumber')
            ->orderBy('s.holeNumber', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Meilleur score par trou avec le joueur qui l'a réalisé.
     *
     * @return array<int, array{holeNumber: int, player: string, strokes: int}>
     */
    public function findBestScoresPerHoleWithPlayer(): array
    {
        $minStrokesPerHole = $this->createQueryBuilder('s2')
            ->select('MIN(s2.strokes)')
            ->where('s2.holeNumber = s.holeNumber')
            ->getDQL();

        return $this->createQueryBuilder('s')
            ->select('s.holeNumber AS holeNumber', 'u.username AS player', 's.strokes AS strokes')
            ->join('s.user', 'u')
            ->where(sprintf('s.strokes = (%s)', $minStrokesPerHole))
            ->groupBy('s.holeNumber')
            ->addGroupBy('u.username')
            ->addGroupBy('s.strokes')
            ->orderBy('s.holeNumber', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Nombre de parties jouées par trou (pour le graphique).
     *
     * @return array<int, array{holeNumber: int, gamesCount: int}>
     */
    public function countGamesPerHole(): array
    {
        return $this->createQueryBuilder('s')
            ->select('s.holeNumber AS holeNumber', 'COUNT(s.id) AS gamesCount')
            ->groupBy('s.holeNumber')
            ->orderBy('s.holeNumber', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
