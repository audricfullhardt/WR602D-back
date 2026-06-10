<?php

namespace App\Service\Score;

use App\Entity\Score;
use App\Service\Mailer\MailerClientInterface;

/**
 * Responsabilité unique : notifier la création d'un score.
 */
class ScoreNotifier
{
    public function __construct(
        private MailerClientInterface $mailer,
    ) {
    }

    public function notifyScoreCreated(Score $score): void
    {
        $user = $score->getUser();

        if (null === $user) {
            return;
        }

        $this->mailer->send(
            (string) $user->getEmail(),
            'Votre score a bien été enregistré',
            'score_created',
            [
                'username' => $user->getUsername(),
                'holeNumber' => $score->getHoleNumber(),
                'strokes' => $score->getStrokes(),
                'completedAt' => $score->getCompletedAt()?->format(\DateTimeInterface::ATOM),
            ],
        );
    }
}
