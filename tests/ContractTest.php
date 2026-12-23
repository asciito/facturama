<?php

use Asciito\Facturama\Attributes\Endpoint;
use Asciito\Facturama\Exceptions\AuthenticationException;
use Asciito\Facturama\Exceptions\ServerException;
use Asciito\Facturama\Exceptions\ValidationException;
use Asciito\Facturama\Facturama;
use Asciito\Facturama\Tests\FakeTransport;
use Asciito\Facturama\Tests\SchemaExample;
use Asciito\Facturama\Transport\Request;
use Asciito\Facturama\Transport\Response;
use Asciito\Facturama\Transport\TransportException;

use function Asciito\Facturama\Tests\spec;
use function Asciito\Facturama\Tests\testConfig;
use function Asciito\Facturama\Tests\thrownBy;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';
require_once __DIR__.'/SchemaExample.php';

/*
| One contract test per implemented operation, each run with the call of
| tests/Contract/calls.php: the request the SDK builds is the one the spec
| describes and the answer the spec documents is read without an error.
*/

/**
 * @return array<string, Closure(Facturama): mixed> keyed by operationId
 */
function contractCalls(): array
{
    return require __DIR__.'/Contract/calls.php';
}

/**
 * @return array<string, mixed>
 */
function contractSpec(): array
{
    static $spec = null;

    return $spec ??= spec();
}

/**
 * The operations of the spec by operationId, each with its aliases: the
 * operations whose id is the same plus trailing digits (`Cfdi_Get2`).
 *
 * @return array<string, list<array{verb: string, path: string, query: list<string>, body: array<string, mixed>|null, responses: list<string>}>>
 */
function contractOperations(): array
{
    $all = [];

    foreach (contractSpec()['paths'] as $path => $item) {
        foreach ($item as $verb => $operation) {
            $all[$operation['operationId']] = [
                'verb' => strtoupper($verb),
                'path' => $path,
                'query' => array_values(array_map(
                    fn (array $parameter) => $parameter['name'],
                    array_filter($operation['parameters'] ?? [], fn (array $parameter) => $parameter['in'] === 'query'),
                )),
                'body' => $operation['requestBody']['content']['application/json']['schema'] ?? null,
                'responses' => array_map('strval', array_keys($operation['responses'] ?? [])),
            ];
        }
    }

    $operations = [];

    foreach ($all as $id => $operation) {
        $base = preg_replace('/\d+$/', '', $id);
        $operations[$base !== $id && isset($all[$base]) ? $base : $id][] = $operation;
    }

    return $operations;
}

/**
 * Whether a sent path is the path of the spec: each {parameter} takes one
 * segment and the rest compares without case.
 */
function contractPathMatches(string $path, string $specPath): bool
{
    $segments = explode('/', trim($path, '/'));
    $specSegments = explode('/', trim($specPath, '/'));

    if (count($segments) !== count($specSegments)) {
        return false;
    }

    foreach ($specSegments as $index => $specSegment) {
        $isParameter = preg_match('/^\{.+\}$/', $specSegment) === 1;

        if ($isParameter ? $segments[$index] === '' : strcasecmp($segments[$index], $specSegment) !== 0) {
            return false;
        }
    }

    return true;
}

/**
 * The properties of a body schema: through a $ref, a oneOf or anyOf of a
 * single schema and the parts of an allOf, as bin/spec reads them. Null
 * when the body is not an object with properties.
 *
 * @param  array<string, mixed>|null  $schema
 * @return list<string>|null
 */
function contractBodyProperties(?array $schema): ?array
{
    if ($schema === null) {
        return null;
    }

    if (isset($schema['$ref'])) {
        return contractBodyProperties(contractSpec()['components']['schemas'][basename($schema['$ref'])] ?? null);
    }

    $alternatives = $schema['oneOf'] ?? $schema['anyOf'] ?? null;

    if ($alternatives !== null) {
        return count($alternatives) === 1 ? contractBodyProperties($alternatives[0]) : null;
    }

    $properties = array_map('strval', array_keys($schema['properties'] ?? []));

    foreach ($schema['allOf'] ?? [] as $part) {
        $resolved = contractBodyProperties($part);

        if ($resolved === null) {
            return null;
        }

        array_push($properties, ...$resolved);
    }

    if ($properties === [] || ($schema['type'] ?? 'object') !== 'object') {
        return null;
    }

    return array_values(array_unique($properties));
}

/**
 * What a request does differently from the operation of the spec, or
 * nothing when it is the request the spec describes.
 *
 * @return list<string>
 */
function contractProblems(Request $request, string $operationId): array
{
    $path = (string) parse_url($request->url, PHP_URL_PATH);
    $operation = current(array_filter(
        contractOperations()[$operationId] ?? [],
        fn (array $candidate) => $candidate['verb'] === $request->method && contractPathMatches($path, $candidate['path']),
    ));

    if ($operation === false) {
        return ["{$request->method} {$path} is not {$operationId} nor one of its aliases"];
    }

    $problems = [];

    foreach (array_keys($request->query) as $key) {
        if (! in_array($key, $operation['query'], true)) {
            $problems[] = "query [{$key}] is not a query parameter of {$operationId}";
        }
    }

    if (in_array($request->method, ['POST', 'PUT'], true)) {
        $properties = contractBodyProperties($operation['body']) ?? [];

        foreach (array_keys($request->json ?? []) as $key) {
            if (! in_array((string) $key, $properties, true)) {
                $problems[] = "body [{$key}] is not a property of the body of {$operationId}";
            }
        }
    } elseif ($request->json !== null) {
        $problems[] = "a {$request->method} of {$operationId} sends a body";
    }

    return $problems;
}

/**
 * The answer the spec documents for an operation: the example of its 200
 * schema, else its recorded sandbox answer, else an empty 204 when the spec
 * documents one, else an empty list. An operation whose recorded answer is
 * in tests/Schemas/differences.php gets that answer instead (the first such
 * fixture by name): what the sandbox answers wins over the spec, and the SDK
 * reads the fields the spec leaves out (IsCancelable, IsValid).
 */
function contractAnswer(string $operationId): Response
{
    $recorded = require __DIR__.'/Schemas/recorded.php';
    $differing = array_keys(array_intersect_key(
        array_filter($recorded, fn (?array $answer) => $answer !== null && $answer[0] === $operationId),
        require __DIR__.'/Schemas/differences.php',
    ));
    sort($differing);

    if ($differing !== []) {
        return FakeTransport::fixture($differing[0]);
    }

    $schema = __DIR__."/Schemas/{$operationId}.200.json";

    if (is_file($schema)) {
        $example = SchemaExample::for(json_decode((string) file_get_contents($schema), true, flags: JSON_THROW_ON_ERROR));

        return FakeTransport::answer(json_encode($example, JSON_THROW_ON_ERROR));
    }

    foreach ($recorded as $fixture => $answers) {
        if ($answers !== null && $answers[0] === $operationId) {
            return FakeTransport::fixture($fixture);
        }
    }

    $documents204 = in_array('204', array_merge(...array_column(contractOperations()[$operationId], 'responses')), true);

    return $documents204 ? FakeTransport::answer('', 204) : FakeTransport::answer([]);
}

/**
 * Runs the call of an operation and turns any PHP warning or notice it
 * raises into an exception, so a key read that is not in the answer fails
 * instead of passing with a wrong value.
 */
function contractRun(string $operationId, FakeTransport $transport): mixed
{
    set_error_handler(function (int $level, string $message, string $file, int $line): never {
        throw new ErrorException($message, 0, $level, $file, $line);
    });

    try {
        return contractCalls()[$operationId](new Facturama($transport, testConfig()));
    } finally {
        restore_error_handler();
    }
}

/**
 * The endpoint of every public method of src/Resources/ and whether the
 * method is a shell that throws NotImplementedException.
 *
 * @return list<array{endpoint: Endpoint, shell: bool}>
 */
function contractEndpoints(): array
{
    $endpoints = [];

    foreach (glob(dirname(__DIR__).'/src/Resources/*.php') ?: [] as $file) {
        $class = new ReflectionClass('Asciito\\Facturama\\Resources\\'.basename($file, '.php'));
        $lines = file($file) ?: [];

        foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            foreach ($method->getAttributes(Endpoint::class) as $attribute) {
                $source = implode('', array_slice($lines, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));

                $endpoints[] = [
                    'endpoint' => $attribute->newInstance(),
                    'shell' => str_contains($source, 'NotImplementedException'),
                ];
            }
        }
    }

    return $endpoints;
}

it('sends the request the spec describes', function (string $operationId) {
    $transport = new FakeTransport([contractAnswer($operationId)]);

    try {
        contractRun($operationId, $transport);
    } catch (Throwable $exception) {
        if ($transport->requests === []) {
            throw $exception;
        }
    }

    expect($transport->requests)->toHaveCount(1)
        ->and(contractProblems($transport->requests[0], $operationId))->toBe([]);
})->with(array_keys(contractCalls()));

it('reads the answer the spec documents', function (string $operationId) {
    $transport = new FakeTransport([contractAnswer($operationId)]);

    contractRun($operationId, $transport);

    expect($transport->requests)->toHaveCount(1);
})->with(array_keys(contractCalls()));

it('maps the errors of every resource', function (string $operationId, Closure $failure, string $exception, bool $retried) {
    $retries = 2;
    $retry = current(array_filter(contractEndpoints(), fn (array $method) => $method['endpoint']->operationId === $operationId))['endpoint']->retry;
    $transport = new FakeTransport(array_map(fn () => $failure(), range(0, $retries)));
    $thrown = thrownBy(fn () => contractCalls()[$operationId](new Facturama($transport, testConfig(retries: $retries))));

    expect($thrown)->toBeInstanceOf($exception)
        ->and($transport->requests)->toHaveCount($retried && $retry ? 1 + $retries : 1);
})->with([
    'Account' => ['SuscriptionPlan_Get'],
    'Account write' => ['TaxEntity_Update'],
    'BranchOffices' => ['BranchOffice_Get'],
    'BranchOffices write' => ['BranchOffice_Post'],
    'Catalogs' => ['Catalogs_Currencies'],
    'Cfdis' => ['CfdisLite_Get'],
    'Cfdis write' => ['CfdisLitev4_CreateCfdiLite'],
    'Csds write' => ['CsdsLite_Post'],
    'Customers' => ['Client_Get'],
    'Customers write' => ['Client_Post'],
    'Products' => ['Product_Get'],
    'Products write' => ['Product_Post'],
    'Retentions' => ['Retenciones_Get'],
    'Retentions write' => ['Retencionesv2_Post'],
    'WebCfdis' => ['Cfdi_Get'],
    'WebCfdis write' => ['Cfdisv3_Post'],
])->with([
    'a 400' => [fn () => FakeTransport::answer(['Message' => 'La solicitud no es válida.'], 400), ValidationException::class, false],
    'a 401' => [fn () => FakeTransport::answer('', 401), AuthenticationException::class, false],
    'a 403' => [fn () => FakeTransport::answer('', 403), AuthenticationException::class, false],
    'a 503' => [fn () => FakeTransport::answer('Service Unavailable', 503), ServerException::class, true],
    'a lost connection' => [fn () => new TransportException('Connection timed out.'), ServerException::class, true],
]);

it('covers every implemented operation', function () {
    $implemented = array_column(array_filter(
        array_map(fn (array $method) => $method + ['operationId' => $method['endpoint']->operationId], contractEndpoints()),
        fn (array $method) => $method['operationId'] !== null && ! $method['shell'],
    ), 'operationId');

    expect(array_keys(contractCalls()))->toHaveCount(66)
        ->toEqualCanonicalizing(array_values(array_unique($implemented)));
});
