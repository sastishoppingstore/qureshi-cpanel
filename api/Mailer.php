<?php

class Mailer {
    private string $host;
    private int $port;
    private string $username;
    private string $password;
    private string $fromEmail;
    private string $fromName;
    private $socket = null;
    private bool $useTls = false;

    public function __construct() {
        $this->host = SMTP_HOST;
        $this->port = SMTP_PORT;
        $this->username = SMTP_USER;
        $this->password = SMTP_PASS;
        $this->fromEmail = SMTP_FROM_EMAIL;
        $this->fromName = SMTP_FROM_NAME;
    }

    public function send(string $to, string $subject, string $htmlBody): bool {
        try {
            $this->connect();
            $this->authenticate();

            $boundary = md5(uniqid(mt_rand(), true));

            $domain = substr(strrchr($this->fromEmail, "@"), 1) ?: 'qureshijobhunter.online';
            $messageId = "<" . md5(uniqid(mt_rand(), true)) . "@" . $domain . ">";

            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "To: {$to}\r\n";
            $headers .= "From: {$this->fromName} <{$this->fromEmail}>\r\n";
            $headers .= "Reply-To: {$this->fromEmail}\r\n";
            $headers .= "Message-ID: {$messageId}\r\n";
            $headers .= "X-Mailer: QureshiJobHunter/PHP\r\n";
            $headers .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";

            $plainText = strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $htmlBody));

            $body = "--{$boundary}\r\n";
            $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= base64_encode($plainText) . "\r\n\r\n";
            $body .= "--{$boundary}\r\n";
            $body .= "Content-Type: text/html; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= base64_encode($htmlBody) . "\r\n\r\n";
            $body .= "--{$boundary}--";

            $this->sendCommand("MAIL FROM:<{$this->fromEmail}>", 250);
            $this->sendCommand("RCPT TO:<{$to}>", 250);
            $this->sendCommand("DATA", 354);
            $this->sendRaw("Date: " . date('r') . "\r\n");
            $this->sendRaw("Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n");
            $this->sendRaw($headers . "\r\n");
            $this->sendRaw($body . "\r\n.");
            $this->readReply(250);

            $this->disconnect();
            return true;
        } catch (Exception $e) {
            $this->disconnect();
            @file_put_contents(__DIR__ . '/smtp_error.txt', "[" . date('Y-m-d H:i:s') . "] SMTP Error: " . $e->getMessage() . "\n", FILE_APPEND);
            error_log("Mailer Error: " . $e->getMessage());

            // Fallback to PHP mail() if SMTP fails
            try {
                $headersFallback = "MIME-Version: 1.0\r\n";
                $headersFallback .= "From: {$this->fromName} <{$this->fromEmail}>\r\n";
                $headersFallback .= "Content-Type: text/html; charset=UTF-8\r\n";
                $sentFallback = mail($to, $subject, $htmlBody, $headersFallback);
                if (!$sentFallback) {
                    throw new Exception("PHP mail() function returned false.");
                }
                return true;
            } catch (Exception $mailErr) {
                @file_put_contents(__DIR__ . '/smtp_error.txt', "[" . date('Y-m-d H:i:s') . "] Mail Fallback Error: " . $mailErr->getMessage() . "\n", FILE_APPEND);
                error_log("Mail() fallback also failed: " . $mailErr->getMessage());
                return false;
            }
        }
    }

    private function connect(): void {
        $errno = 0;
        $errstr = '';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ]);

        // List of connection strategies to try in order
        $strategies = [];

        // 1. Try configured port with SSL/TLS if appropriate
        if ($this->port == 465) {
            $strategies[] = ['remote' => "ssl://{$this->host}:465", 'use_context' => true];
            $strategies[] = ['remote' => "tcp://{$this->host}:465", 'use_context' => false];
        } elseif ($this->port == 587) {
            $strategies[] = ['remote' => "tls://{$this->host}:587", 'use_context' => true];
            $strategies[] = ['remote' => "tcp://{$this->host}:587", 'use_context' => false];
        } else {
            // General port configured
            $strategies[] = ['remote' => "tcp://{$this->host}:{$this->port}", 'use_context' => false];
            $strategies[] = ['remote' => "ssl://{$this->host}:{$this->port}", 'use_context' => true];
            $strategies[] = ['remote' => "tls://{$this->host}:{$this->port}", 'use_context' => true];
        }

        // 2. Standard fallback list
        $fallbacks = [
            ['remote' => "ssl://{$this->host}:465", 'port' => 465, 'use_context' => true],
            ['remote' => "tcp://{$this->host}:465", 'port' => 465, 'use_context' => false],
            ['remote' => "tls://{$this->host}:587", 'port' => 587, 'use_context' => true],
            ['remote' => "tcp://{$this->host}:587", 'port' => 587, 'use_context' => false],
            ['remote' => "tcp://{$this->host}:25", 'port' => 25, 'use_context' => false],
            ['remote' => "tcp://{$this->host}:2525", 'port' => 2525, 'use_context' => false],
        ];

        // Run the strategies
        foreach ($strategies as $strat) {
            $this->socket = @stream_socket_client($strat['remote'], $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $strat['use_context'] ? $context : null);
            if ($this->socket) {
                break;
            }
        }

        if (!$this->socket) {
            foreach ($fallbacks as $fallback) {
                // Avoid retrying what we just tried
                $alreadyTried = false;
                foreach ($strategies as $strat) {
                    if ($strat['remote'] === $fallback['remote']) {
                        $alreadyTried = true;
                        break;
                    }
                }
                if ($alreadyTried) continue;

                $this->socket = @stream_socket_client($fallback['remote'], $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $fallback['use_context'] ? $context : null);
                if ($this->socket) {
                    $this->port = $fallback['port'];
                    break;
                }
            }
        }

        if (!$this->socket) {
            throw new Exception("Failed to connect to SMTP server {$this->host} on any port. Error: $errstr ($errno)");
        }

        $this->readReply(220);
        $this->sendCommand("EHLO " . gethostname(), 250);
    }

    private function authenticate(): void {
        $this->sendCommand("AUTH LOGIN", 334);
        $this->sendRaw(base64_encode($this->username));
        $this->readReply(334);
        $this->sendRaw(base64_encode($this->password));
        $this->readReply(235);
    }

    private function sendCommand(string $cmd, int $expected): void {
        $this->sendRaw($cmd);
        $this->readReply($expected);
    }

    private function sendRaw(string $data): void {
        if (!$this->socket) throw new Exception("No socket connection");
        fwrite($this->socket, $data . "\r\n");
    }

    private function readReply(int $expected): string {
        if (!$this->socket) throw new Exception("No socket connection");
        $response = '';
        while ($line = fgets($this->socket, 512)) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        $code = (int)substr($response, 0, 3);
        if ($code !== $expected) {
            throw new Exception("SMTP error: expected $expected, got $code - $response");
        }
        return $response;
    }

    private function disconnect(): void {
        if ($this->socket) {
            try { $this->sendCommand("QUIT", 221); } catch (Exception $e) {}
            fclose($this->socket);
            $this->socket = null;
        }
    }
}
