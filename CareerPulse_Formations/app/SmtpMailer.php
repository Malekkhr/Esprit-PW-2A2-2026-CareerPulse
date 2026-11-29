<?php
declare(strict_types=1);

namespace CareerPulse;

use RuntimeException;

/** Envoi SMTP autonome, sans dépendance Composer supplémentaire. */
final class SmtpMailer
{
    /**
     * @param array<string, mixed> $config
     * @throws RuntimeException si la connexion ou l'envoi SMTP échoue
     */
    public static function send(array $config, string $toEmail, string $subject, string $body): void
    {
        $host = trim((string) ($config['host'] ?? ''));
        $port = (int) ($config['port'] ?? 587);
        $encryption = strtolower(trim((string) ($config['encryption'] ?? 'tls')));
        $username = trim((string) ($config['username'] ?? ''));
        $password = preg_replace('/\s+/', '', (string) ($config['password'] ?? '')) ?? '';
        $fromEmail = trim((string) ($config['from_email'] ?? $username));
        $fromName = trim((string) ($config['from_name'] ?? 'CareerPulse'));
        $timeout = max(5, min(60, (int) ($config['timeout'] ?? 15)));

        if ($host === '' || $port < 1 || $port > 65535) {
            throw new RuntimeException('Configuration SMTP invalide : hôte ou port manquant.');
        }
        if (!in_array($encryption, ['tls', 'starttls', 'ssl'], true)) {
            throw new RuntimeException('Configuration SMTP invalide : encryption doit être tls ou ssl.');
        }
        if ($username === '' || $password === '') {
            throw new RuntimeException('Configuration SMTP incomplète : identifiant ou mot de passe absent.');
        }
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL) || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Configuration SMTP invalide : adresse e-mail incorrecte.');
        }

        $implicitTls = $encryption === 'ssl';
        $scheme = $implicitTls ? 'ssl://' : 'tcp://';
        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => $host,
            'SNI_enabled' => true,
        ]]);
        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            $scheme . $host . ':' . $port,
            $errno,
            $errstr,
            $timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if (!is_resource($socket)) {
            throw new RuntimeException('Connexion au serveur SMTP impossible (' . $errno . '). ' . $errstr);
        }

        stream_set_timeout($socket, $timeout);
        try {
            self::expectResponse($socket, [220]);
            $clientName = preg_replace('/[^A-Za-z0-9.-]/', '', (string) gethostname()) ?: 'localhost';
            self::command($socket, 'EHLO ' . $clientName, [250]);

            if (!$implicitTls) {
                self::command($socket, 'STARTTLS', [220]);
                if (@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                    throw new RuntimeException('La négociation TLS avec le serveur SMTP a échoué.');
                }
                self::command($socket, 'EHLO ' . $clientName, [250]);
            }

            self::command($socket, 'AUTH LOGIN', [334]);
            self::command($socket, base64_encode($username), [334]);
            self::command($socket, base64_encode($password), [235]);
            self::command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
            self::command($socket, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
            self::command($socket, 'DATA', [354]);

            $safeFromName = str_replace(["\r", "\n"], ' ', $fromName);
            $headers = [
                'Date: ' . date(DATE_RFC2822),
                'From: ' . self::encodeHeader($safeFromName) . ' <' . $fromEmail . '>',
                'To: <' . $toEmail . '>',
                'Subject: ' . self::encodeHeader($subject),
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
            ];
            $message = implode("\r\n", $headers) . "\r\n\r\n"
                . chunk_split(base64_encode($body), 76, "\r\n") . ".\r\n";
            self::writeAll($socket, $message);
            self::expectResponse($socket, [250]);

            // Le message est déjà accepté ; une réponse QUIT ratée ne doit pas signaler un échec.
            try {
                self::command($socket, 'QUIT', [221]);
            } catch (RuntimeException $ignored) {
                // Envoi confirmé par la réponse 250 après DATA.
            }
        } finally {
            fclose($socket);
        }
    }

    /** @param resource $socket */
    private static function command($socket, string $command, array $expectedCodes): string
    {
        self::writeAll($socket, $command . "\r\n");
        return self::expectResponse($socket, $expectedCodes);
    }

    /** @param resource $socket */
    private static function expectResponse($socket, array $expectedCodes): string
    {
        $response = '';
        $lastLine = '';
        do {
            $line = fgets($socket, 515);
            if ($line === false) {
                $meta = stream_get_meta_data($socket);
                $reason = !empty($meta['timed_out']) ? 'délai dépassé' : 'connexion interrompue';
                throw new RuntimeException('Réponse SMTP absente (' . $reason . ').');
            }
            $response .= $line;
            $lastLine = $line;
            if (preg_match('/^\d{3}-/', $line)) {
                continue;
            }
            if (preg_match('/^\d{3}(?:\s|$)/', $line)) {
                break;
            }
            throw new RuntimeException('Réponse SMTP illisible.');
        } while (true);

        $code = (int) substr($lastLine, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            $detail = trim(preg_replace('/\s+/', ' ', $response) ?? '');
            throw new RuntimeException('Le serveur SMTP a répondu ' . $code . ': ' . $detail);
        }
        return $response;
    }

    /** @param resource $socket */
    private static function writeAll($socket, string $data): void
    {
        $length = strlen($data);
        $written = 0;
        while ($written < $length) {
            $count = fwrite($socket, substr($data, $written));
            if ($count === false || $count === 0) {
                throw new RuntimeException('Écriture vers le serveur SMTP impossible.');
            }
            $written += $count;
        }
    }

    private static function encodeHeader(string $value): string
    {
        $value = str_replace(["\r", "\n"], ' ', $value);
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}
