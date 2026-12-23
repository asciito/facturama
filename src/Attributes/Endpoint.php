<?php

namespace Asciito\Facturama\Attributes;

use Attribute;

/**
 * The Facturama operation a resource method runs. Resource::send() reads it
 * to build the request, and StructureTest checks it against the spec.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class Endpoint
{
    /**
     * @param  'GET'|'POST'|'PUT'|'DELETE'  $method
     * @param  string  $path  With a {key} for each path parameter.
     * @param  string|null  $operationId  The spec operation; null only for the calls Facturama has and its spec does not.
     * @param  list<string>  $query  The keys of the options that go in the query.
     * @param  bool  $retry  Whether a 5xx or a lost connection is retried.
     */
    public function __construct(
        public string $method,
        public string $path,
        public ?string $operationId = null,
        public array $query = [],
        public bool $retry = true,
    ) {}
}
