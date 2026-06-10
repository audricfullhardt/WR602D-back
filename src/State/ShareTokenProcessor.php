<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\ShareToken;
use App\Service\Score\ScoreSharer;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<ShareToken, ShareToken>
 */
class ShareTokenProcessor implements ProcessorInterface
{
    public function __construct(
        private ScoreSharer $scoreSharer,
    ) {
    }

    /**
     * @param ShareToken $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ShareToken
    {
        $score = $data->getScore();

        if (null === $score) {
            throw new UnprocessableEntityHttpException('Un score est requis pour générer un lien de partage.');
        }

        return $this->scoreSharer->share($score);
    }
}
