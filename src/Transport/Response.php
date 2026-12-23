<?php

namespace Asciito\Facturama\Transport;

/**
 * The answer of Facturama, whatever its status, as any transport hands it back.
 */
final readonly class Response
{
    /**
     * @param  array<string, list<string>>  $headers
     */
    public function __construct(
        public int $status,
        public array $headers = [],
        public string $body = '',
    ) {}

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    /**
     * The decoded body, or one of its top-level keys. Null when the body is
     * not JSON or the key is missing.
     */
    public function json(?string $key = null): mixed
    {
        $data = json_decode($this->body, true);

        if ($key === null) {
            return $data;
        }

        return is_array($data) ? ($data[$key] ?? null) : null;
    }

    /**
     * The values of a header joined by commas, matched in any case.
     */
    public function header(string $name): ?string
    {
        foreach ($this->headers as $header => $values) {
            if (strcasecmp($header, $name) === 0) {
                return implode(', ', $values);
            }
        }

        return null;
    }

    public function successful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function clientError(): bool
    {
        return $this->status >= 400 && $this->status < 500;
    }

    public function serverError(): bool
    {
        return $this->status >= 500;
    }
}
