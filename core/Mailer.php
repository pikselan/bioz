<?php

declare(strict_types=1);

namespace Bioz\Core;

use RuntimeException;
use Throwable;

/** Sends transactional mail via log file, PHP mail() or a minimal SMTP client. */
final class Mailer
{
    /** @var array */
    private $config;
    /** @var Logger */
    private $logger;
    /** @var array[] messages sent in this process (inspected by tests) */
    public $sent = [];

    public function __construct(array $config, Logger $logger)
    {
        $this->config = $config;
        $this->logger = $logger;
    }

    public function driver(): string
    {
        return (string) $this->config['driver'];
    }

    public function send(string $to, string $subject, string $html): bool
    {
        $to = self::sanitizeHeader($to);
        $subject = self::sanitizeHeader($subject);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $this->sent[] = ['to' => $to, 'subject' => $subject, 'html' => $html];

        try {
            switch ($this->driver()) {
                case 'smtp':
                    $this->sendSmtp($to, $subject, $html);
                    break;
                case 'mail':
                    if (!mail($to, $this->encodeHeader($subject), chunk_split(base64_encode($html)), $this->headers(), '-f' . $this->config['from_address'])) {
                        throw new RuntimeException('mail() returned false');
                    }
                    break;
                case 'array':
                    break;
                default:
                    $this->logger->write('MAIL', 'To: ' . $to . ' | Subject: ' . $subject . "\n" . trim(strip_tags(str_replace('<a href="', '<a href="', $html), '<a>')), [], 'mail');
            }
        } catch (Throwable $exception) {
            $this->logger->error('Mail delivery failed: ' . $exception->getMessage(), ['to' => $to]);
            return false;
        }
        return true;
    }

    private static function sanitizeHeader(string $value): string
    {
        return trim(str_replace(["\r", "\n", "\0"], '', $value));
    }

    private function encodeHeader(string $value): string
    {
        return preg_match('/[^\x20-\x7E]/', $value) ? '=?UTF-8?B?' . base64_encode($value) . '?=' : $value;
    }

    private function headers(): string
    {
        $from = self::sanitizeHeader((string) $this->config['from_address']);
        $name = $this->encodeHeader(self::sanitizeHeader((string) $this->config['from_name']));
        return implode("\r\n", [
            'From: ' . $name . ' <' . $from . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ]);
    }

    private function sendSmtp(string $to, string $subject, string $html): void
    {
        $smtp = $this->config['smtp'];
        $host = (string) $smtp['host'];
        $remote = ($smtp['encryption'] === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . (int) $smtp['port'];
        $socket = @stream_socket_client($remote, $errno, $error, 15);
        if ($socket === false) {
            throw new RuntimeException('SMTP connection failed: ' . $error);
        }
        stream_set_timeout($socket, 15);

        try {
            $this->expect($socket, 220);
            $hostname = preg_replace('/[^a-z0-9.-]/i', '', (string) (gethostname() ?: 'localhost'));
            $this->command($socket, 'EHLO ' . $hostname, 250);
            if ($smtp['encryption'] === 'tls') {
                $this->command($socket, 'STARTTLS', 220);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('STARTTLS negotiation failed');
                }
                $this->command($socket, 'EHLO ' . $hostname, 250);
            }
            if ($smtp['user'] !== '') {
                $this->command($socket, 'AUTH LOGIN', 334);
                $this->command($socket, base64_encode($smtp['user']), 334);
                $this->command($socket, base64_encode($smtp['pass']), 235);
            }
            $from = self::sanitizeHeader((string) $this->config['from_address']);
            $this->command($socket, 'MAIL FROM:<' . $from . '>', 250);
            $this->command($socket, 'RCPT TO:<' . $to . '>', 250);
            $this->command($socket, 'DATA', 354);
            $message = 'Date: ' . gmdate('r') . "\r\n"
                . 'To: <' . $to . ">\r\n"
                . 'Subject: ' . $this->encodeHeader($subject) . "\r\n"
                . 'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . substr((string) strrchr($from, '@'), 1) . ">\r\n"
                . $this->headers() . "\r\n\r\n"
                . chunk_split(base64_encode($html));
            // Dot-stuffing (RFC 5321 4.5.2)
            $message = preg_replace('/^\./m', '..', $message);
            fwrite($socket, $message . "\r\n.\r\n");
            $this->expect($socket, 250);
            $this->command($socket, 'QUIT', 221);
        } finally {
            fclose($socket);
        }
    }

    /** @param resource $socket */
    private function command($socket, string $line, int $expected): void
    {
        fwrite($socket, $line . "\r\n");
        $this->expect($socket, $expected);
    }

    /** @param resource $socket */
    private function expect($socket, int $code): void
    {
        $reply = '';
        do {
            $line = fgets($socket, 1000);
            if ($line === false) {
                throw new RuntimeException('SMTP connection closed unexpectedly');
            }
            $reply .= $line;
        } while (isset($line[3]) && $line[3] === '-');

        if ((int) substr($reply, 0, 3) !== $code) {
            throw new RuntimeException('SMTP error: ' . trim($reply));
        }
    }
}
