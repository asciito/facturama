<?php

namespace Asciito\Facturama\Transport;

/**
 * One call to Facturama as the Client builds it, ready for any transport.
 * The headers carry the credential: never log nor keep a Request.
 */
final readonly class Request
{
    /**
     * @param  'GET'|'POST'|'PUT'|'DELETE'  $method
     * @param  string  $url  Absolute, without the query.
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>  $query
     * @param  array<array-key, mixed>|null  $json  The body; null sends none.
     * @param  int  $timeout  Seconds to wait for the answer.
     * @param  int  $connectTimeout  Seconds to wait for the connection.
     */
    public function __construct(
        public string $method,
        public string $url,
        #[\SensitiveParameter]
        public array $headers = [],
        public array $query = [],
        #[\SensitiveParameter]
        public ?array $json = null,
        public int $timeout = 30,
        public int $connectTimeout = 10,
    ) {}

    /**
     * A dump never shows the credential nor the body, which may be a CSD.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['headers' => '***', 'json' => $this->json === null ? null : '***'] + get_object_vars($this);
    }
}
