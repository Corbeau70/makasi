<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public function __construct(
        public string $body = '',
        public int $status = 200,
        public array $headers = []
    ) {
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return self::raw(['ok' => true, 'data' => $data], $status);
    }

    public static function error(int $status, string $message, string $code = 'error', array $fields = []): self
    {
        $err = ['code' => $code, 'message' => $message];
        if ($fields) {
            $err['fields'] = $fields;
        }
        return self::raw(['ok' => false, 'error' => $err], $status);
    }

    private static function raw(array $payload, int $status): self
    {
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR;
        return new self(json_encode($payload, $flags) ?: '{"ok":false}', $status, [
            'Content-Type'  => 'application/json; charset=utf-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    public static function html(string $html, int $status = 200): self
    {
        return new self($html, $status, ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-store']);
    }

    public static function redirect(string $url, int $status = 302): self
    {
        return new self('', $status, ['Location' => $url]);
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $k => $v) {
            header($k . ': ' . $v);
        }
        echo $this->body;
    }
}
