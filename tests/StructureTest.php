<?php

use Asciito\Facturama\Attributes\Endpoint;

use function Asciito\Facturama\Tests\spec;

require_once __DIR__.'/Helpers.php';

/*
| Every resource method runs one operation of spec/openapi.json, declared in
| its #[Endpoint]. When the spec changes, these tests say which method no
| longer matches it.
*/

/**
 * Every public method each class of src/Resources/ declares itself.
 *
 * @return array<string, ReflectionMethod> keyed by Class::method
 */
function resourceMethods(): array
{
    $methods = [];

    foreach (glob(dirname(__DIR__).'/src/Resources/*.php') ?: [] as $file) {
        $class = new ReflectionClass('Asciito\\Facturama\\Resources\\'.basename($file, '.php'));

        foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() === $class->getName()) {
                $methods["{$class->getShortName()}::{$method->getName()}"] = $method;
            }
        }
    }

    return $methods;
}

/**
 * The endpoint of each resource method that declares one.
 *
 * @return array<string, Endpoint> keyed by Class::method
 */
function resourceEndpoints(): array
{
    $endpoints = [];

    foreach (resourceMethods() as $name => $method) {
        foreach ($method->getAttributes(Endpoint::class) as $attribute) {
            $endpoints[$name] = $attribute->newInstance();
        }
    }

    return $endpoints;
}

/**
 * The operations of the spec by operationId, each with its aliases: the
 * operations whose id is the same plus trailing digits (`Cfdi_Get2`).
 *
 * @return array<string, list<array{verb: string, path: string, query: list<string>}>>
 */
function specOperationsWithAliases(): array
{
    $spec = spec();
    $all = [];

    foreach ($spec['paths'] as $path => $item) {
        foreach (['get', 'post', 'put', 'delete', 'patch'] as $verb) {
            if (isset($item[$verb])) {
                $parameters = $item[$verb]['parameters'] ?? [];

                $all[$item[$verb]['operationId']] = [
                    'verb' => strtoupper($verb),
                    'path' => $path,
                    'query' => array_values(array_map(
                        fn (array $parameter) => $parameter['name'],
                        array_filter($parameters, fn (array $parameter) => $parameter['in'] === 'query'),
                    )),
                ];
            }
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
 * The indexes of the segments of $path that fill a parameter of $specPath,
 * or null when the paths do not match. Segments compare without case.
 *
 * @return list<int>|null
 */
function fixedParameters(string $path, string $specPath): ?array
{
    $segments = explode('/', trim($path, '/'));
    $specSegments = explode('/', trim($specPath, '/'));

    if (count($segments) !== count($specSegments)) {
        return null;
    }

    $fixed = [];

    foreach ($specSegments as $index => $specSegment) {
        if (preg_match('/^\{.+\}$/', $specSegment) === 1) {
            if (preg_match('/^\{.+\}$/', $segments[$index]) !== 1) {
                $fixed[] = $index;
            }
        } elseif (strcasecmp($segments[$index], $specSegment) !== 0) {
            return null;
        }
    }

    return $fixed;
}

it('knows laravel only in the laravel transport', function () {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__).'/src', FilesystemIterator::SKIP_DOTS));
    $laravel = array_filter(
        iterator_to_array($files, false),
        fn (SplFileInfo $file) => str_contains((string) file_get_contents($file->getPathname()), 'Illuminate\\'),
    );

    expect(array_values(array_map(fn (SplFileInfo $file) => $file->getFilename(), $laravel)))->toBe(['LaravelTransport.php']);
});

it('declares an endpoint on every public method of a resource', function () {
    $methods = resourceMethods();
    $withoutOne = array_filter($methods, fn (ReflectionMethod $method) => count($method->getAttributes(Endpoint::class)) !== 1);

    expect($methods)->not->toBeEmpty()
        ->and(array_keys($withoutOne))->toBe([]);
});

it('matches every endpoint with the spec', function () {
    $operations = specOperationsWithAliases();
    $mismatches = [];
    $withoutOperation = [];
    $byOperation = [];

    foreach (resourceEndpoints() as $method => $endpoint) {
        if ($endpoint->operationId === null) {
            $withoutOperation[] = "{$endpoint->method} {$endpoint->path}";

            continue;
        }

        $match = null;

        foreach ($operations[$endpoint->operationId] ?? [] as $operation) {
            $fixed = $operation['verb'] === $endpoint->method ? fixedParameters($endpoint->path, $operation['path']) : null;

            if ($fixed !== null) {
                $match = $operation + ['fixed' => $fixed];

                break;
            }
        }

        if ($match === null) {
            $mismatches[] = "{$method}: {$endpoint->method} {$endpoint->path} is not {$endpoint->operationId} nor one of its aliases.";

            continue;
        }

        foreach (array_diff($endpoint->query, $match['query']) as $key) {
            $mismatches[] = "{$method}: [{$key}] is not a query parameter of {$endpoint->operationId}.";
        }

        $byOperation[$endpoint->operationId][$method] = ['path' => strtolower($endpoint->path), 'fixed' => $match['fixed']];
    }

    foreach ($byOperation as $operationId => $methods) {
        $paths = array_column($methods, 'path');

        if (count($methods) > 1 && (count(array_unique($paths)) !== count($paths) || in_array([], array_column($methods, 'fixed'), true))) {
            $mismatches[] = implode(', ', array_keys($methods))." share {$operationId} without fixing different path parameters.";
        }
    }

    sort($withoutOperation);

    expect($mismatches)->toBe([])
        ->and($withoutOperation)->toBe(['GET /cfdi', 'POST /cif']);
});

it('gives every unique operation of the spec a method', function () {
    $spec = spec();
    $unique = array_keys(specOperationsWithAliases());
    $declared = array_values(array_filter(array_map(fn (Endpoint $endpoint) => $endpoint->operationId, resourceEndpoints())));

    $all = [];

    foreach ($spec['paths'] as $item) {
        foreach ($item as $operation) {
            $all[] = $operation['operationId'];
        }
    }

    expect($unique)->toHaveCount(68)
        ->and(array_values(array_diff($unique, $declared)))->toBe([])
        ->and(array_values(array_intersect($declared, array_diff($all, $unique))))->toBe([]);
});

it('names every operation as spec/names.php says', function () {
    $names = require dirname(__DIR__).'/spec/names.php';
    $endpoints = resourceEndpoints();
    $misnamed = [];

    foreach ($names as $operationId => [$resource, $method]) {
        if (($endpoints["{$resource}::{$method}"] ?? null)?->operationId !== $operationId) {
            $misnamed[] = "{$operationId} => {$resource}::{$method}";
        }
    }

    expect(array_keys($names))->toEqualCanonicalizing(array_keys(specOperationsWithAliases()))
        ->and($misnamed)->toBe([]);
});
