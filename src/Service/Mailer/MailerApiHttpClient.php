<?php

namespace App\Service\Mailer;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class MailerApiHttpClient implements MailerClientInterface
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
        #[Autowire('%env(MAILER_SERVICE_URL)%')]
        private string $mailerServiceUrl,
    ) {
    }

    public function send(string $to, string $subject, string $template, array $context = []): void
    {
        try {
            $this->httpClient->request('POST', rtrim($this->mailerServiceUrl, '/').'/send', [
                'json' => [
                    'to' => $to,
                    'subject' => $subject,
                    'template' => $template,
                    'context' => $context,
                ],
            ]);
        } catch (ExceptionInterface $e) {
            $this->logger->error('Échec de l\'appel au micro-service mailer.', [
                'exception' => $e,
                'to' => $to,
                'template' => $template,
            ]);
        }
    }
}
