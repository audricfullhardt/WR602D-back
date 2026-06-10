<?php

namespace App\Service\Score;

use App\Entity\Score;
use App\Entity\ShareToken;
use App\Service\Mailer\MailerClientInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;

/**
 * Responsabilité unique : créer un lien de partage (ShareToken) pour un score
 * et déclencher son envoi par e-mail.
 */
class ScoreSharer
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private MailerClientInterface $mailer,
        #[Autowire('%env(int:SHARE_TOKEN_TTL_HOURS)%')]
        private int $ttlHours,
    ) {
    }

    public function share(Score $score): ShareToken
    {
        $shareToken = new ShareToken();
        $shareToken->setScore($score);
        $shareToken->setToken(Uuid::v4()->toRfc4122());

        if ($this->ttlHours > 0) {
            $shareToken->setExpiresAt(
                $shareToken->getCreatedAt()->add(new \DateInterval('PT'.$this->ttlHours.'H'))
            );
        }

        $this->entityManager->persist($shareToken);
        $this->entityManager->flush();

        $user = $score->getUser();

        if (null !== $user) {
            $this->mailer->send(
                (string) $user->getEmail(),
                'Votre score est prêt à être partagé',
                'score_shared',
                [
                    'username' => $user->getUsername(),
                    'token' => $shareToken->getToken(),
                    'holeNumber' => $score->getHoleNumber(),
                    'strokes' => $score->getStrokes(),
                    'expiresAt' => $shareToken->getExpiresAt()?->format(\DateTimeInterface::ATOM),
                ],
            );
        }

        return $shareToken;
    }
}
