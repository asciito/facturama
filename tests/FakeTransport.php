<?php

namespace Asciito\Facturama\Tests;

use Asciito\Facturama\Transport\Request;
use Asciito\Facturama\Transport\Response;
use Asciito\Facturama\Transport\Transport;
use Asciito\Facturama\Transport\TransportException;
use RuntimeException;

/**
 * A transport that hands out its answers in order, keeps every request it
 * receives and refuses one more than it was given.
 */
final class FakeTransport implements Transport
{
    /** @var list<Request> */
    public array $requests = [];

    /**
     * @param  list<Response|TransportException>  $answers
     */
    public function __construct(private array $answers) {}

    /**
     * An answer with a JSON body, or a raw one when the body is a string.
     */
    public static function answer(mixed $body = '', int $status = 200): Response
    {
        return new Response(
            $status,
            ['Content-Type' => ['application/json']],
            is_string($body) ? $body : json_encode($body, JSON_THROW_ON_ERROR),
        );
    }

    /**
     * The recorded sandbox answer of tests/Fixtures/{name}.json.
     */
    public static function fixture(string $name): Response
    {
        $fixture = fixture($name);

        return self::answer($fixture['body'], $fixture['status']);
    }

    /**
     * Each request as "GET /path?query", without the sandbox host.
     *
     * @return list<string>
     */
    public function sent(): array
    {
        return array_map(function (Request $request): string {
            $path = str_replace('https://apisandbox.facturama.mx', '', $request->url);
            $query = http_build_query($request->query, '', '&', PHP_QUERY_RFC3986);

            return "{$request->method} {$path}".($query === '' ? '' : "?{$query}");
        }, $this->requests);
    }

    public function send(Request $request): Response
    {
        $this->requests[] = $request;
        $answer = array_shift($this->answers);

        if ($answer === null) {
            throw new RuntimeException("Unexpected request {$request->method} {$request->url}.");
        }

        if ($answer instanceof TransportException) {
            throw $answer;
        }

        return $answer;
    }
}
