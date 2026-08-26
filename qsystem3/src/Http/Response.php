<?php

declare(strict_types=1);

namespace QSystem3\Http;

final class Response
{
    public function __construct(
        private readonly string $body,
        private readonly int $status = 200,
        private readonly string $contentType = 'text/html; charset=UTF-8',
        private readonly ?string $location = null,
    ) {
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status);
    }

    public static function text(string $body, int $status = 200): self
    {
        return new self($body, $status, 'text/plain; charset=UTF-8');
    }

    public static function json(array $data, int $status = 200): self
    {
        return new self(json_encode($data, JSON_THROW_ON_ERROR), $status, 'application/json; charset=UTF-8');
    }

    public static function redirect(string $location): self
    {
        return new self('<!doctype html><title>Redirecting</title><a href="' . htmlspecialchars($location, ENT_QUOTES, 'UTF-8') . '">Continue</a>', 303, 'text/html; charset=UTF-8', $location);
    }

    public function send(): void
    {
        http_response_code($this->status);
        header('Content-Type: ' . $this->contentType);
        header('Cache-Control: no-store');
        if ($this->location !== null) {
            header('Location: ' . $this->location);
        }
        echo $this->body;
    }
}
