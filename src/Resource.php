<?php

namespace Asciito\Facturama;

use Asciito\Facturama\Attributes\Endpoint;
use Asciito\Facturama\Transport\Response;
use LogicException;
use ReflectionMethod;

/**
 * A group of Facturama calls. Each public method declares its operation
 * with an #[Endpoint] and calls send(__FUNCTION__, …), which builds the
 * request from it. The client stays private to this class.
 */
abstract class Resource
{
    final public function __construct(private readonly Client $client) {}

    /**
     * Sends the request the #[Endpoint] of the given method declares: each
     * {key} of its path is replaced by the encoded value of $path, the keys
     * of $options it lists in its query go in the query (a null is left
     * out) and the rest is the JSON body of a POST or a PUT.
     *
     * @param  string  $method  The name of the method whose endpoint is sent.
     * @param  array<string, string>  $path
     * @param  array<string, mixed>  $options
     *
     * @throws LogicException when the call does not match its endpoint.
     */
    final protected function send(string $method, array $path = [], #[\SensitiveParameter] array $options = []): Response
    {
        $endpoint = $this->endpoint($method);

        $query = array_filter(
            array_intersect_key($options, array_flip($endpoint->query)),
            fn (mixed $value) => $value !== null,
        );
        $body = array_diff_key($options, array_flip($endpoint->query));
        $hasBody = in_array($endpoint->method, ['POST', 'PUT'], true);

        if (! $hasBody && $body !== []) {
            throw new LogicException(sprintf(
                'A %s sends no body: [%s] are not query keys of %s::%s().',
                $endpoint->method, implode(', ', array_keys($body)), static::class, $method,
            ));
        }

        return $this->client->request(
            $endpoint->method,
            $this->path($endpoint, $method, $path),
            query: $query,
            json: $hasBody ? $body : null,
            retry: $endpoint->retry,
        );
    }

    private function endpoint(string $method): Endpoint
    {
        $attributes = method_exists($this, $method)
            ? (new ReflectionMethod(static::class, $method))->getAttributes(Endpoint::class)
            : [];

        if ($attributes === []) {
            throw new LogicException(sprintf('%s::%s() declares no #[Endpoint].', static::class, $method));
        }

        return $attributes[0]->newInstance();
    }

    /**
     * @param  array<string, string>  $values
     */
    private function path(Endpoint $endpoint, string $method, array $values): string
    {
        preg_match_all('/\{([^}]+)\}/', $endpoint->path, $matches);
        $keys = $matches[1];

        $missing = array_diff($keys, array_keys($values));
        $unknown = array_diff(array_keys($values), $keys);

        if ($missing !== [] || $unknown !== []) {
            throw new LogicException(sprintf(
                '%s::%s() needs the path parameters [%s] and got [%s].',
                static::class, $method, implode(', ', $keys), implode(', ', array_keys($values)),
            ));
        }

        $replacements = [];

        foreach ($keys as $key) {
            $replacements['{'.$key.'}'] = rawurlencode($values[$key]);
        }

        return strtr($endpoint->path, $replacements);
    }
}
