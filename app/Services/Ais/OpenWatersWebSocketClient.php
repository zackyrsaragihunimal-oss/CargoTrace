<?php

namespace App\Services\Ais;

use RuntimeException;

/**
 * Lightweight RFC 6455 TLS WebSocket client tailored for Open Waters AIS streaming.
 * Uses pure PHP streams so it runs natively without extra Composer extensions or packages.
 */
class OpenWatersWebSocketClient
{
    private const GUID = '258EAFA5-E914-47DA-95CA-C5AB0DC85B11';

    /** @var resource|null */
    private $stream = null;

    /** @var resource|null */
    private $writeStream = null;

    private string $readBuffer = '';

    private string $fragmentBuffer = '';

    private int $fragmentOpcode = 0;

    public function __destruct()
    {
        $this->close();
    }

    /**
     * Connect over TLS/TCP to an Open Waters WebSocket endpoint and perform HTTP Upgrade.
     */
    public function connect(
        string $wsUrl,
        string $userAgent,
        ?string $bearerToken = null,
        int $timeoutSeconds = 10
    ): void {
        $this->close();

        $parts = parse_url($wsUrl);
        if (! is_array($parts) || empty($parts['host'])) {
            throw new RuntimeException('Invalid Open Waters WebSocket URL.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'wss'));
        $host = (string) $parts['host'];
        $port = (int) ($parts['port'] ?? ($scheme === 'wss' ? 443 : 80));
        $path = (string) ($parts['path'] ?? '/');
        if (! empty($parts['query'])) {
            $path .= '?' . $parts['query'];
        }

        $transport = $scheme === 'wss' ? 'tls' : 'tcp';
        $errno = 0;
        $errstr = '';

        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
                'SNI_enabled' => true,
                'peer_name' => $host,
            ],
        ]);

        $stream = @stream_socket_client(
            "{$transport}://{$host}:{$port}",
            $errno,
            $errstr,
            max(3, $timeoutSeconds),
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (! is_resource($stream)) {
            throw new RuntimeException("WebSocket connection failed ({$errno}): {$errstr}");
        }

        stream_set_timeout($stream, max(2, $timeoutSeconds));
        $this->stream = $stream;
        $this->writeStream = $stream;
        $this->readBuffer = '';

        $this->performHandshake($host, $path, $userAgent, $bearerToken);
    }

    /**
     * Attach already-open PHP stream(s) (primarily for deterministic unit testing).
     *
     * @param  resource  $stream
     * @param  resource|null  $writeStream
     */
    public function attachStream($stream, $writeStream = null): void
    {
        if (! is_resource($stream)) {
            throw new RuntimeException('Provided WebSocket test stream is not a valid resource.');
        }
        if ($writeStream !== null && ! is_resource($writeStream)) {
            throw new RuntimeException('Provided WebSocket test write stream is not a valid resource.');
        }

        $this->close();
        $this->stream = $stream;
        $this->writeStream = $writeStream ?? $stream;
        $this->readBuffer = '';
    }

    public function isConnected(): bool
    {
        if (! is_resource($this->stream)) {
            return false;
        }

        return ! feof($this->stream);
    }

    public function setReadTimeout(int $seconds, int $microseconds = 0): void
    {
        if (is_resource($this->stream)) {
            stream_set_timeout($this->stream, max(0, $seconds), max(0, $microseconds));
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function sendJson(array $payload): void
    {
        $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $this->sendFrame(0x1, $encoded);
    }

    public function sendPing(string $payload = 'ping'): void
    {
        $this->sendFrame(0x9, substr($payload, 0, 125));
    }

    public function sendPong(string $payload = ''): void
    {
        $this->sendFrame(0xA, substr($payload, 0, 125));
    }

    /**
     * Read the next text frame (decoded JSON array or string), automatically handling ping/pong/close.
     *
     * @return array{kind: string, message?: array<string, mixed>, raw?: string, code?: int}|null
     */
    public function receiveNext(): ?array
    {
        if (! is_resource($this->stream)) {
            throw new RuntimeException('WebSocket stream is closed.');
        }

        while (true) {
            $frame = $this->readRawFrame();
            if ($frame === null) {
                $meta = stream_get_meta_data($this->stream);
                if (! empty($meta['eof'])) {
                    return ['kind' => 'eof'];
                }

                return null; // Read timeout; connection still open.
            }

            $opcode = $frame['opcode'];
            $fin = $frame['fin'];
            $payload = $frame['payload'];

            if ($opcode === 0x9) { // Ping -> Pong keepalive
                $this->sendPong($payload);
                continue;
            }

            if ($opcode === 0xA) { // Pong
                return ['kind' => 'pong'];
            }

            if ($opcode === 0x8) { // Close
                $closeCode = strlen($payload) >= 2 ? unpack('n', substr($payload, 0, 2))[1] : 1000;

                return ['kind' => 'close', 'code' => (int) $closeCode];
            }

            if ($opcode === 0x0) { // Continuation
                if ($this->fragmentOpcode === 0) {
                    continue;
                }
                $this->fragmentBuffer .= $payload;
                if (! $fin) {
                    continue;
                }
                $opcode = $this->fragmentOpcode;
                $payload = $this->fragmentBuffer;
                $this->fragmentBuffer = '';
                $this->fragmentOpcode = 0;
            } elseif (! $fin) {
                $this->fragmentOpcode = $opcode;
                $this->fragmentBuffer = $payload;
                continue;
            }

            if ($opcode === 0x1 || $opcode === 0x2) {
                $decoded = json_decode($payload, true);

                return is_array($decoded)
                    ? ['kind' => 'json', 'message' => $decoded]
                    : ['kind' => 'text', 'raw' => $payload];
            }
        }
    }

    public function close(): void
    {
        $writer = $this->writeStream ?? $this->stream;
        if (is_resource($writer)) {
            @fwrite($writer, $this->encodeMaskedFrame(0x8, pack('n', 1000)));
        }
        if (is_resource($this->writeStream) && $this->writeStream !== $this->stream) {
            @fclose($this->writeStream);
        }
        if (is_resource($this->stream)) {
            @fclose($this->stream);
        }

        $this->stream = null;
        $this->writeStream = null;
        $this->readBuffer = '';
        $this->fragmentBuffer = '';
        $this->fragmentOpcode = 0;
    }

    /**
     * Build a valid RFC 6455 unmasked server frame (helper for tests & framing checks).
     */
    public static function encodeServerFrame(int $opcode, string $payload, bool $fin = true): string
    {
        $b1 = ($fin ? 0x80 : 0x00) | ($opcode & 0x0F);
        $len = strlen($payload);
        $header = chr($b1);

        if ($len <= 125) {
            $header .= chr($len);
        } elseif ($len <= 65535) {
            $header .= chr(126) . pack('n', $len);
        } else {
            $header .= chr(127) . pack('J', $len);
        }

        return $header . $payload;
    }

    private function performHandshake(string $host, string $path, string $userAgent, ?string $bearerToken): void
    {
        if (! is_resource($this->stream)) {
            throw new RuntimeException('Cannot perform WebSocket handshake without an active socket.');
        }

        $key = base64_encode(random_bytes(16));
        $headers = [
            "GET {$path} HTTP/1.1",
            "Host: {$host}",
            'Upgrade: websocket',
            'Connection: Upgrade',
            "Sec-WebSocket-Key: {$key}",
            'Sec-WebSocket-Version: 13',
            'User-Agent: ' . ($userAgent !== '' ? $userAgent : 'CargoTrace-Maritime/1.0'),
        ];

        $token = trim((string) $bearerToken);
        if ($token !== '') {
            $headers[] = "Authorization: Bearer {$token}";
        }

        $request = implode("\r\n", $headers) . "\r\n\r\n";
        if (@fwrite($this->stream, $request) === false) {
            throw new RuntimeException('Failed to write WebSocket upgrade handshake.');
        }

        $rawHeaders = '';
        while (strlen($rawHeaders) < 16384) {
            $chunk = @fread($this->stream, 4096);
            if ($chunk === false || $chunk === '') {
                break;
            }
            $this->readBuffer .= $chunk;
            $pos = strpos($this->readBuffer, "\r\n\r\n");
            if ($pos !== false) {
                $rawHeaders = substr($this->readBuffer, 0, $pos);
                $this->readBuffer = substr($this->readBuffer, $pos + 4);
                break;
            }
        }

        if ($rawHeaders === '' || stripos($rawHeaders, '101 Switching Protocols') === false) {
            $firstLine = strtok($rawHeaders !== '' ? $rawHeaders : 'Empty response', "\r\n");
            throw new RuntimeException("WebSocket upgrade rejected: {$firstLine}");
        }

        $expectedAccept = self::computeAcceptKey($key);
        if (! preg_match('/^Sec-WebSocket-Accept:\s*([^\r\n]+)/mi', $rawHeaders, $matches) || trim($matches[1]) !== $expectedAccept) {
            throw new RuntimeException('WebSocket server failed Sec-WebSocket-Accept verification.');
        }
    }

    public static function computeAcceptKey(string $secWebSocketKey): string
    {
        return base64_encode(sha1(trim($secWebSocketKey) . self::GUID, true));
    }

    private function sendFrame(int $opcode, string $payload): void
    {
        $writer = $this->writeStream ?? $this->stream;
        if (! is_resource($writer)) {
            throw new RuntimeException('Cannot send WebSocket frame on closed connection.');
        }

        $frame = $this->encodeMaskedFrame($opcode, $payload);
        $total = strlen($frame);
        $written = 0;

        while ($written < $total) {
            $bytes = @fwrite($writer, substr($frame, $written));
            if ($bytes === false || $bytes === 0) {
                throw new RuntimeException('Failed to write WebSocket frame.');
            }
            $written += $bytes;
        }
    }

    private function encodeMaskedFrame(int $opcode, string $payload): string
    {
        $len = strlen($payload);
        $mask = random_bytes(4);
        $header = chr(0x80 | ($opcode & 0x0F));

        if ($len <= 125) {
            $header .= chr(0x80 | $len);
        } elseif ($len <= 65535) {
            $header .= chr(0x80 | 126) . pack('n', $len);
        } else {
            $header .= chr(0x80 | 127) . pack('J', $len);
        }

        $masked = '';
        for ($i = 0; $i < $len; $i++) {
            $masked .= $payload[$i] ^ $mask[$i % 4];
        }

        return $header . $mask . $masked;
    }

    /**
     * @return array{fin: bool, opcode: int, payload: string}|null
     */
    private function readRawFrame(): ?array
    {
        $head = $this->readExactBytes(2);
        if ($head === null) {
            return null;
        }

        $b1 = ord($head[0]);
        $b2 = ord($head[1]);
        $fin = ($b1 & 0x80) !== 0;
        $opcode = $b1 & 0x0F;
        $masked = ($b2 & 0x80) !== 0;
        $len = $b2 & 0x7F;

        if ($len === 126) {
            $ext = $this->readExactBytes(2);
            if ($ext === null) {
                return null;
            }
            $len = unpack('n', $ext)[1];
        } elseif ($len === 127) {
            $ext = $this->readExactBytes(8);
            if ($ext === null) {
                return null;
            }
            $len = unpack('J', $ext)[1];
        }

        $maskKey = $masked ? $this->readExactBytes(4) : '';
        if ($masked && $maskKey === null) {
            return null;
        }

        $payload = $len > 0 ? $this->readExactBytes((int) $len) : '';
        if ($payload === null) {
            return null;
        }

        if ($masked && $maskKey !== '') {
            for ($i = 0; $i < strlen($payload); $i++) {
                $payload[$i] = $payload[$i] ^ $maskKey[$i % 4];
            }
        }

        return [
            'fin' => $fin,
            'opcode' => $opcode,
            'payload' => $payload,
        ];
    }

    private function readExactBytes(int $length): ?string
    {
        if ($length <= 0) {
            return '';
        }

        while (strlen($this->readBuffer) < $length) {
            if (! is_resource($this->stream) || feof($this->stream)) {
                return null;
            }

            $chunk = @fread($this->stream, max(1, $length - strlen($this->readBuffer)));
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($this->stream);
                if (! empty($meta['timed_out']) || ! empty($meta['eof'])) {
                    return null;
                }
                return null;
            }

            $this->readBuffer .= $chunk;
        }

        $out = substr($this->readBuffer, 0, $length);
        $this->readBuffer = substr($this->readBuffer, $length);

        return $out;
    }
}
