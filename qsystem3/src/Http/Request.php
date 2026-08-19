<?php

declare(strict_types=1);

namespace QSystem3\Http;

final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $post,
    ) {
    }

    public static function fromGlobals(): self
    {
        return new self(
            strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            parse_url((string)($_SERVER['REQUEST_URI'] ?? '/qsystem3/'), PHP_URL_PATH) ?: '/',
            $_GET,
            $_POST,
        );
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }
}
