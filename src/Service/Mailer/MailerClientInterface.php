<?php

namespace App\Service\Mailer;

interface MailerClientInterface
{
    /**
     * Envoie une demande d'e-mail au micro-service mailer.
     *
     * @param array<string, mixed> $context
     */
    public function send(string $to, string $subject, string $template, array $context = []): void;
}
