<?php

namespace Asciito\Facturama;

use Asciito\Facturama\Exceptions\AuthenticationException;
use Asciito\Facturama\Exceptions\ServerException;
use Asciito\Facturama\Exceptions\ValidationException;
use Asciito\Facturama\Transport\Request;
use Asciito\Facturama\Transport\Response;
use Asciito\Facturama\Transport\Transport;
use Asciito\Facturama\Transport\TransportException;

/**
 * Sends the requests of every resource with the credential, the host and
 * the time limits of the Config, through any Transport.
 */
final class Client
{
    public function __construct(
        private readonly Transport $transport,
        private readonly Config $config,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     */
    public function get(string $path, array $query = []): Response
    {
        return $this->request('GET', $path, query: $query);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    public function post(string $path, #[\SensitiveParameter] array $body): Response
    {
        return $this->request('POST', $path, json: $body);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    public function put(string $path, #[\SensitiveParameter] array $body): Response
    {
        return $this->request('PUT', $path, json: $body);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    public function delete(string $path, array $query = []): Response
    {
        return $this->request('DELETE', $path, query: $query);
    }

    /**
     * Any 2xx (201 when stamping, 208 for a repeated folio and date) and 304
     * are a success. A 5xx, a timeout or a lost connection is retried up to
     * Config::$retries times, or never when $retry is false; a 4xx and the
     * 500 Facturama answers for a body that misses fields are not.
     *
     * @param  'GET'|'POST'|'PUT'|'DELETE'  $method
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>|null  $json  The body; null sends none.
     */
    public function request(string $method, string $path, array $query = [], #[\SensitiveParameter] ?array $json = null, bool $retry = true): Response
    {
        $request = $this->build($method, $path, $query, $json);
        $retries = $retry ? $this->config->retries : 0;
        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                $response = $this->transport->send($request);
            } catch (TransportException $exception) {
                if ($attempt > $retries) {
                    throw ServerException::fromConnection($exception);
                }

                $this->pause();

                continue;
            }

            if (in_array($response->status(), [401, 403], true)) {
                throw AuthenticationException::fromResponse($response);
            }

            if ($response->clientError() || $this->isValidationError($response)) {
                throw ValidationException::fromResponse($response);
            }

            if (! $response->serverError()) {
                return $response;
            }

            if ($attempt > $retries) {
                throw ServerException::fromResponse($response);
            }

            $this->pause();
        }
    }

    private function isValidationError(Response $response): bool
    {
        $exceptionType = $response->status() === 500 ? $response->json('ExceptionType') : null;

        return is_string($exceptionType) && str_ends_with($exceptionType, 'ValidationException');
    }

    private function pause(): void
    {
        if ($this->config->retryDelayMs > 0) {
            usleep($this->config->retryDelayMs * 1000);
        }
    }

    /**
     * @param  'GET'|'POST'|'PUT'|'DELETE'  $method
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>|null  $json
     */
    private function build(string $method, string $path, array $query, #[\SensitiveParameter] ?array $json): Request
    {
        $headers = [
            'Authorization' => 'Basic '.base64_encode("{$this->config->user}:{$this->config->password}"),
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];

        return new Request(
            method: $method,
            url: rtrim($this->config->baseUrl(), '/').'/'.ltrim($path, '/'),
            headers: $headers,
            query: $query,
            json: $json,
            timeout: $this->config->timeout,
            connectTimeout: $this->config->connectTimeout,
        );
    }
}
