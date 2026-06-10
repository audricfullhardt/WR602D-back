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
}
