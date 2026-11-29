<?php
declare(strict_types=1);

namespace CareerPulse\Mail;

use RuntimeException;

/** Petit client SMTP authentifié (STARTTLS ou SMTPS), sans dépendance Composer. */
final class SmtpMailer
{
    /** Envoie un e-mail texte UTF-8 à l'aide de la configuration locale SMTP. */
    public function send(string $recipient, string $subject, string $body): void
    {
        $root = dirname(__DIR__, 2);
        $config = require $root . '/config/mail.php';
        $localConfig = $root . '/config/mail.local.php';
        if (is_file($localConfig)) {
            $config = array_replace($config, require $localConfig);
        }

        foreach (['host', 'username', 'password', 'from_email'] as $key) {
            if (!isset($config[$key]) || trim((string) $config[$key]) === '') {
                throw new RuntimeException('Configuration SMTP incomplète.');
            }
        }
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || !filter_var((string) $config['from_email'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Adresse e-mail SMTP invalide.');
        }

        $host = (string) $config['host'];
        $port = (int) ($config['port'] ?? 587);
        $encryption = (string) ($config['encryption'] ?? 'tls');
        $timeout = max(5, min(60, (int) ($config['timeout'] ?? 15)));
        if ($host === '' || $port < 1 || $port > 65535 || !in_array($encryption, ['tls', 'ssl'], true)) {
            throw new RuntimeException('Paramètres SMTP invalides.');
        }

        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => $host,
            'SNI_enabled' => true,
        ]]);
        $scheme = $encryption === 'ssl' ? 'ssl' : 'tcp';
        $remote = sprintf('%s://%s:%d', $scheme, $host, $port);
        $this->stream = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if (!is_resource($this->stream)) {
            throw new RuntimeException('Connexion au serveur SMTP impossible (' . $errno . ').');
        }
        stream_set_timeout($this->stream, $timeout);

        try {
            $this->expect([220]);
            $identity = preg_replace('/[^A-Za-z0-9.-]/', '', (string) ($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
            $this->command('EHLO ' . $identity, [250]);

            if ($encryption === 'tls') {
                $this->command('STARTTLS', [220]);
                $cryptoEnabled = stream_socket_enable_crypto($this->stream, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($cryptoEnabled !== true) {
                    throw new RuntimeException('Échec de la négociation TLS avec le serveur SMTP.');
                }
                $this->command('EHLO ' . $identity, [250]);
            }

            $this->command('AUTH LOGIN', [334]);
            $this->command(base64_encode((string) $config['username']), [334]);
            $this->command(base64_encode((string) $config['password']), [235]);
            $this->command('MAIL FROM:<' . $config['from_email'] . '>', [250]);
            $this->command('RCPT TO:<' . $recipient . '>', [250, 251]);
            $this->command('DATA', [354]);

            $fromName = trim(preg_replace('/[\r\n]+/', ' ', (string) ($config['from_name'] ?? 'CareerPulse')));
            $serverName = preg_replace('/[^A-Za-z0-9.-]/', '', $identity) ?: 'localhost';
            $headers = [
                'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $config['from_email'] . '>',
                'To: <' . $recipient . '>',
                'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
                'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $serverName . '>',
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: quoted-printable',
            ];
            $encodedBody = quoted_printable_encode(str_replace(["\r\n", "\r"], "\n", $body));
            $encodedBody = preg_replace('/^\./m', '..', $encodedBody);
            $message = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", $encodedBody);
            $this->write($message . "\r\n.\r\n");
            $this->expect([250]);
            $this->command('QUIT', [221]);
        } finally {
            if (is_resource($this->stream)) {
                fclose($this->stream);
            }
        }
    }

    /** @var resource|null */
    private $stream = null;

    /** @param list<int> $accepted */
    private function command(string $command, array $accepted): void
    {
        $this->write($command . "\r\n");
        $this->expect($accepted);
    }

    private function write(string $data): void
    {
        $length = strlen($data);
        $written = 0;
        while ($written < $length) {
            $count = fwrite($this->stream, substr($data, $written));
            if ($count === false || $count === 0) {
                throw new RuntimeException('Écriture SMTP interrompue.');
            }
            $written += $count;
        }
    }

    /** @param list<int> $accepted */
    private function expect(array $accepted): void
    {
        $reply = '';
        do {
            $line = fgets($this->stream, 2048);
            if ($line === false) {
                $meta = stream_get_meta_data($this->stream);
                throw new RuntimeException(!empty($meta['timed_out']) ? 'Délai d’attente SMTP dépassé.' : 'Réponse SMTP manquante.');
            }
            $reply = $line;
        } while (isset($line[3]) && $line[3] === '-');

        $status = (int) substr($reply, 0, 3);
        if (!in_array($status, $accepted, true)) {
            throw new RuntimeException('Le serveur SMTP a refusé une commande (code ' . $status . ').');
        }
    }
}
