<?php
declare(strict_types=1);

namespace App\Domain\Router;

/**
 * Minimal RouterOS API client (login as in RouterOS 6.43 and later).
 * A sentence is a list of length-prefixed words ended by an empty word.
 * Connect only through the VPN, or use api-ssl.
 */
final class RouterOsClient
{
    /** @param resource $stream an open socket */
    public function __construct(private $stream)
    {
    }

    public static function connect(string $host, int $port = 8728, int $timeout = 5, bool $tls = false): self
    {
        // api-ssl routers normally use a self-signed certificate.
        $context = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
        $scheme = $tls ? 'tls' : 'tcp';
        $stream = @stream_socket_client("{$scheme}://{$host}:{$port}", $errno, $error, $timeout, STREAM_CLIENT_CONNECT, $context);
        if ($stream === false) {
            throw new RouterException("Cannot reach router {$host}:{$port}: {$error}");
        }
        stream_set_timeout($stream, $timeout);

        return new self($stream);
    }

    public function login(string $user, string $password): void
    {
        $this->command(['/login', "=name={$user}", "=password={$password}"]);
    }

    /**
     * @param string[] $words
     * @return array<int, array<string, string>> one entry per !re reply
     */
    public function command(array $words): array
    {
        foreach ($words as $word) {
            $this->write(self::encodeLength(strlen($word)) . $word);
        }
        $this->write("\0");

        $rows = [];
        $trap = null;
        while (true) {
            $reply = $this->readSentence();
            $type = array_shift($reply);
            $attributes = [];
            foreach ($reply as $word) {
                if (str_starts_with($word, '=')) {
                    [$key, $value] = array_pad(explode('=', substr($word, 1), 2), 2, '');
                    $attributes[$key] = $value;
                }
            }
            if ($type === '!re') {
                $rows[] = $attributes;
            } elseif ($type === '!trap') {
                $trap = $attributes['message'] ?? 'unknown router error';
            } elseif ($type === '!fatal') {
                throw new RouterException('Router closed the session.');
            } elseif ($type === '!done') {
                if ($trap !== null) {
                    throw new RouterException($trap);
                }

                return $rows;
            }
        }
    }

    public static function encodeLength(int $length): string
    {
        return match (true) {
            $length < 0x80 => chr($length),
            $length < 0x4000 => pack('n', $length | 0x8000),
            $length < 0x200000 => substr(pack('N', $length | 0xC00000), 1),
            $length < 0x10000000 => pack('N', $length | 0xE0000000),
            default => "\xF0" . pack('N', $length),
        };
    }

    private function readLength(): int
    {
        $first = ord($this->read(1));
        [$extra, $mask] = match (true) {
            $first < 0x80 => [0, 0x7F],
            $first < 0xC0 => [1, 0x3F],
            $first < 0xE0 => [2, 0x1F],
            $first < 0xF0 => [3, 0x0F],
            default => [4, 0x00],
        };
        $length = $first & $mask;
        for ($i = 0; $i < $extra; $i++) {
            $length = ($length << 8) | ord($this->read(1));
        }

        return $length;
    }

    /** @return string[] */
    private function readSentence(): array
    {
        $words = [];
        while (($length = $this->readLength()) > 0) {
            if ($length > 1_000_000) {
                throw new RouterException('Router reply is too large.');
            }
            $words[] = $this->read($length);
        }

        return $words;
    }

    private function read(int $length): string
    {
        $data = '';
        while (strlen($data) < $length) {
            $chunk = fread($this->stream, $length - strlen($data));
            if ($chunk === false || $chunk === '') {
                throw new RouterException('Router stopped responding.');
            }
            $data .= $chunk;
        }

        return $data;
    }

    private function write(string $data): void
    {
        while ($data !== '') {
            $written = @fwrite($this->stream, $data);
            if ($written === false || $written === 0) {
                throw new RouterException('Cannot send to router.');
            }
            $data = substr($data, $written);
        }
    }
}
