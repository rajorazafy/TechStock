<?php

declare(strict_types=1);

namespace App\Utils;

use RuntimeException;

final class EmailSender
{
    /** @var Config */
    private $config;

    /** @var string|null */
    private $outboxDirectory;

    public function __construct(Config $config, ?string $outboxDirectory = null)
    {
        $this->config = $config;
        $this->outboxDirectory = $outboxDirectory;
    }

    public function send(string $recipient, string $subject, string $body): void
    {
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false
            || strpos($subject, "\r") !== false
            || strpos($subject, "\n") !== false) {
            throw new RuntimeException('Destinataire ou objet de courriel invalide.');
        }

        if ($this->config->env() === 'development') {
            $this->writeToOutbox($recipient, $subject, $body);
            return;
        }

        $headers = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8";
        if (!mail($recipient, $subject, $body, $headers)) {
            throw new RuntimeException('L’envoi du courriel a échoué.');
        }
    }

    private function writeToOutbox(string $recipient, string $subject, string $body): void
    {
        $directory = $this->outboxDirectory
            ?? dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'mail-outbox';
        $previousUmask = umask(0077);
        try {
            if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
                throw new RuntimeException('Impossible de créer le dossier local de courriels simulés.');
            }
            if (!chmod($directory, 0700)) {
                throw new RuntimeException('Impossible de sécuriser le dossier local de courriels simulés.');
            }

            $path = $directory . DIRECTORY_SEPARATOR . bin2hex(random_bytes(16)) . '.eml';
            $content = "To: {$recipient}\nSubject: {$subject}\nContent-Type: text/plain; charset=UTF-8\n\n{$body}\n";
            if (file_put_contents($path, $content, LOCK_EX) === false || !chmod($path, 0600)) {
                throw new RuntimeException('Impossible d’écrire le courriel simulé.');
            }
        } finally {
            umask($previousUmask);
        }
    }
}
