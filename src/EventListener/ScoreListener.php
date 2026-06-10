<?php

namespace App\EventListener;

use App\Entity\Score;
use App\Service\Score\ScoreNotifier;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Events;

#[AsEntityListener(event: Events::postPersist, method: 'postPersist', entity: Score::class)]
class ScoreListener
{
    public function __construct(
        private ScoreNotifier $scoreNotifier,
    ) {
    }

    public function postPersist(Score $score, PostPersistEventArgs $args): void
    {
        $this->scoreNotifier->notifyScoreCreated($score);
    }
}
