<?php

namespace Asciito\Facturama;

/**
 * How to reach the Facturama Multiemisor API: the portal credential, which
 * host, the time limits and how many times a server error is retried.
 */
final readonly class Config
{
    public function __construct(
        public string $user,
        #[\SensitiveParameter]
        public string $password,
        public bool $sandbox = true,
        public int $timeout = 30,
        public int $connectTimeout = 10,
        public int $retries = 2,
        public int $retryDelayMs = 500,
    ) {}

    public function baseUrl(): string
    {
        return $this->sandbox ? 'https://apisandbox.facturama.mx' : 'https://api.facturama.mx';
    }

    /**
     * A dump never shows the password.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['password' => '***'] + get_object_vars($this);
    }
}
