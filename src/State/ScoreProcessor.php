<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Score;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Injecte l'utilisateur authentifié (issu du JWT) sur le Score avant
 * de déléguer la persistance au processor Doctrine d'API Platform.
 *
 * @implements ProcessorInterface<Score, Score>
 */
class ScoreProcessor implements ProcessorInterface
{
    /**
     * @param ProcessorInterface<Score, Score> $persistProcessor
     */
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $persistProcessor,
        private Security $security,
    ) {
    }

    /**
     * @param Score $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Score
    {
        $user = $this->security->getUser();

        if ($user instanceof User) {
            $data->setUser($user);
        }

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
