<?php
namespace app\common\util;

class SmtpMailer
{
    private $host;
    private $port;
    private $username;
    private $password;
    private $encryption;
    private $fromAddress;
    private $fromName;
    private $timeout = 15;
    private $socket;

    public function __construct(array $config)
    {
        $this->host = (string)($config['host'] ?? '');
        $this->port = (int)($config['port'] ?? 25);
        $this->username = (string)($config['username'] ?? '');
        $this->password = (string)($config['password'] ?? '');
        $this->encryption = strtolower((string)($config['encryption'] ?? 'none'));
        $this->fromAddress = (string)($config['from_address'] ?? $this->username);
        $this->fromName = (string)($config['from_name'] ?? '');
    }

    public function send(string $toAddress, string $subject, string $html, ?string $plainText = null): void
    {
        if ($this->host === '' || $this->username === '' || $this->password === '' || $this->fromAddress === '') {
            throw new \RuntimeException('邮箱配置不完整');
        }

        $this->connect();

        try {
            $this->expect(220);
            $this->command('EHLO localhost', 250);

            if ($this->encryption === 'tls') {
                $this->command('STARTTLS', 220);
                if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('TLS 握手失败');
                }
                $this->command('EHLO localhost', 250);
            }

            $this->command('AUTH LOGIN', 334);
            $this->command(base64_encode($this->username), 334);
            $this->command(base64_encode($this->password), 235);
            $this->command('MAIL FROM:<' . $this->fromAddress . '>', 250);
            $this->command('RCPT TO:<' . $toAddress . '>', [250, 251]);
            $this->command('DATA', 354);
            $this->write($this->buildMessage($toAddress, $subject, $html, $plainText));
            $this->write("\r\n.\r\n");
            $this->expect(250);
            $this->command('QUIT', 221);
        } finally {
            if (is_resource($this->socket)) {
                fclose($this->socket);
            }
            $this->socket = null;
        }
    }

    private function connect(): void
    {
        $transport = $this->encryption === 'ssl' ? 'ssl://' : '';
        $target = $transport . $this->host . ':' . $this->port;
        $socket = @stream_socket_client($target, $errno, $errstr, $this->timeout, STREAM_CLIENT_CONNECT);
        if (!is_resource($socket)) {
            throw new \RuntimeException('SMTP 连接失败: ' . $errstr);
        }

        stream_set_timeout($socket, $this->timeout);
        $this->socket = $socket;
    }

    private function buildMessage(string $toAddress, string $subject, string $html, ?string $plainText = null): string
    {
        $boundary = '=_KaiBlog_' . md5(uniqid((string)mt_rand(), true));
        $plainText = $plainText ?? strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $html));
        $encodedSubject = $this->encodeHeader($subject);
        $fromName = $this->fromName !== '' ? $this->encodeHeader($this->fromName) . ' ' : '';

        $headers = [
            'Date: ' . date('r'),
            'From: ' . $fromName . '<' . $this->fromAddress . '>',
            'To: <' . $toAddress . '>',
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];

        $parts = [
            '--' . $boundary,
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            chunk_split(base64_encode($plainText)),
            '--' . $boundary,
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            chunk_split(base64_encode($html)),
            '--' . $boundary . '--',
            '',
        ];

        return implode("\r\n", array_merge($headers, [''], $parts));
    }

    private function encodeHeader(string $value): string
    {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }

    private function command(string $command, $expectedCodes): void
    {
        $this->write($command . "\r\n");
        $this->expect($expectedCodes);
    }

    private function write(string $data): void
    {
        $written = fwrite($this->socket, $data);
        if ($written === false) {
            throw new \RuntimeException('SMTP 写入失败');
        }
    }

    private function expect($expectedCodes): string
    {
        $expected = (array)$expectedCodes;
        $response = $this->readResponse();
        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expected, true)) {
            throw new \RuntimeException('SMTP 响应异常: ' . trim($response));
        }

        return $response;
    }

    private function readResponse(): string
    {
        $response = '';
        while (($line = fgets($this->socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        }

        if ($response === '') {
            throw new \RuntimeException('SMTP 没有返回响应');
        }

        return $response;
    }
}
