<?php

namespace Asciito\Facturama\Transport;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Sends the requests with any PSR-18 client. PSR-18 defines no time limits,
 * so the timeout and connectTimeout of the Request are not applied: set them
 * on the client you pass in.
 */
final class Psr18Transport implements Transport
{
    public function __construct(
        private readonly ClientInterface $client,
        private readonly RequestFactoryInterface $requests,
        private readonly StreamFactoryInterface $streams,
    ) {}

    public function send(#[\SensitiveParameter] Request $request): Response
    {
        $query = http_build_query($request->query, '', '&', PHP_QUERY_RFC3986);
        $psrRequest = $this->requests->createRequest($request->method, $query === '' ? $request->url : "{$request->url}?{$query}");

        foreach ($request->headers as $name => $value) {
            $psrRequest = $psrRequest->withHeader($name, $value);
        }

        if ($request->json !== null) {
            $psrRequest = $psrRequest->withBody($this->streams->createStream(json_encode($request->json, JSON_THROW_ON_ERROR)));
        }

        try {
            $response = $this->client->sendRequest($psrRequest);
        } catch (ClientExceptionInterface $exception) {
            throw new TransportException($exception->getMessage());
        }

        return new Response(
            $response->getStatusCode(),
            array_map(array_values(...), $response->getHeaders()),
            (string) $response->getBody(),
        );
    }
}
