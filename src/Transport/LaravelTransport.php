<?php

namespace Asciito\Facturama\Transport;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;

/**
 * Sends the requests with the Laravel HTTP client, which an application
 * fakes in its tests with Http::fake(). It needs illuminate/http.
 */
final class LaravelTransport implements Transport
{
    public function __construct(private readonly Factory $http) {}

    public function send(#[\SensitiveParameter] Request $request): Response
    {
        $options = ['query' => $request->query];

        if ($request->json !== null) {
            $options['json'] = $request->json;
        }

        try {
            $response = $this->http
                ->withHeaders($request->headers)
                ->timeout($request->timeout)
                ->connectTimeout($request->connectTimeout)
                ->send($request->method, $request->url, $options);
        } catch (ConnectionException $exception) {
            throw new TransportException($exception->getMessage());
        }

        return new Response(
            $response->status(),
            array_map(array_values(...), $response->headers()),
            $response->body(),
        );
    }
}
