<?php

use Asciito\Facturama\Tests\SchemaValidator;

use function Asciito\Facturama\Tests\spec;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/SchemaValidator.php';

/*
| bin/spec fixtures writes tests/Schemas/<operationId>.<code>.json: the schema
| of each documented JSON answer of each unique operation, every $ref
| resolved. Every recorded success answer of tests/Fixtures/ is listed in
| tests/Schemas/recorded.php and checked against its schema; what the sandbox
| answers unlike the spec is listed in tests/Schemas/differences.php.
*/

/**
 * @return list<string>
 */
function schemaFiles(): array
{
    $files = glob(__DIR__.'/Schemas/*.json') ?: [];
    sort($files);

    return $files;
}

/**
 * The unique operations of the spec (an id ending in digits whose base id
 * exists is an alias), by operationId.
 *
 * @return array<string, array<string, mixed>>
 */
function uniqueOperations(): array
{
    $spec = spec();
    $operations = [];

    foreach ($spec['paths'] as $item) {
        foreach ($item as $operation) {
            $operations[$operation['operationId']] = $operation;
        }
    }

    return array_filter(
        $operations,
        fn (string $id) => preg_replace('/\d+$/', '', $id) === $id || ! isset($operations[preg_replace('/\d+$/', '', $id)]),
        ARRAY_FILTER_USE_KEY,
    );
}

/**
 * <operationId>.<code> of each 200 or 204 answer with a JSON schema.
 *
 * @return list<string>
 */
function documentedJsonAnswers(): array
{
    $answers = [];

    foreach (uniqueOperations() as $id => $operation) {
        foreach (['200', '204'] as $code) {
            if (isset($operation['responses'][$code]['content']['application/json']['schema'])) {
                $answers[] = "{$id}.{$code}";
            }
        }
    }

    return $answers;
}

/**
 * The status of each fixture of tests/Fixtures/, by name.
 *
 * @return array<string, int>
 */
function fixtureStatuses(): array
{
    $statuses = [];

    foreach (glob(__DIR__.'/Fixtures/*.json') ?: [] as $file) {
        $statuses[basename($file, '.json')] = json_decode((string) file_get_contents($file))->status;
    }

    return $statuses;
}

/**
 * The body of a fixture decoded with objects, so that {} and [] stay apart.
 */
function recordedBody(string $name): mixed
{
    return json_decode((string) file_get_contents(__DIR__."/Fixtures/{$name}.json"))->body;
}

/**
 * @return array<string, array{0: string, 1: int}|null>
 */
function recordedAnswers(): array
{
    return require __DIR__.'/Schemas/recorded.php';
}

/**
 * @return array<string, string>
 */
function schemaDifferences(): array
{
    return require __DIR__.'/Schemas/differences.php';
}

function schemaFile(string $operationId, int $code): string
{
    return __DIR__."/Schemas/{$operationId}.{$code}.json";
}

/**
 * The errors of a recorded answer against the schema of its operation.
 *
 * @return list<string>
 */
function recordedErrors(string $name): array
{
    [$operationId, $code] = recordedAnswers()[$name];

    return SchemaValidator::errors(recordedBody($name), json_decode((string) file_get_contents(schemaFile($operationId, $code)), true));
}

/**
 * The recorded answers that have a schema to be checked against.
 *
 * @return array<string, array{0: string}>
 */
function checkedAnswers(): array
{
    $checked = array_filter(recordedAnswers(), fn (?array $answer) => $answer !== null && is_file(schemaFile(...$answer)));

    return array_map(fn (string $name) => [$name], array_combine(array_keys($checked), array_keys($checked)));
}

it('writes one schema per documented json response', function () {
    $answers = documentedJsonAnswers();
    $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/bin/spec').' fixtures 2>&1';
    exec($command, $output, $code);

    expect($code)->toBe(0, implode("\n", $output))
        ->and(uniqueOperations())->toHaveCount(68)
        ->and(implode("\n", $output))->toBe(count($answers).' schemas written.')
        ->and(array_map(fn (string $file) => basename($file, '.json'), schemaFiles()))->toEqualCanonicalizing($answers);

    $hashes = array_map('md5_file', schemaFiles());
    exec($command);

    expect(array_map('md5_file', schemaFiles()))->toBe($hashes);
});

it('resolves every reference of a schema', function () {
    expect(schemaFiles())->not->toBeEmpty();

    foreach (schemaFiles() as $file) {
        expect((string) file_get_contents($file))->not->toContain('"$ref"');
    }
});

it('lists every recorded success answer', function () {
    $successes = array_filter(fixtureStatuses(), fn (int $status) => ($status >= 200 && $status < 300) || $status === 304);
    $operations = uniqueOperations();

    expect(array_keys(recordedAnswers()))->toEqualCanonicalizing(array_keys($successes));

    foreach (array_filter(recordedAnswers()) as $name => [$operationId, $code]) {
        $response = $operations[$operationId]['responses'][$code] ?? null;

        expect(array_keys($operations))->toContain($operationId)
            ->and($code)->toBe($successes[$name] === 204 ? 204 : 200, $name)
            ->and($response)->not->toBeNull($name)
            ->and(is_file(schemaFile($operationId, $code)) || ! isset($response['content']['application/json']['schema']))->toBeTrue($name);
    }
});

it('names the recorded answers the spec gives no schema', function () {
    $unchecked = array_filter(recordedAnswers(), fn (?array $answer) => $answer !== null && ! is_file(schemaFile(...$answer)));

    expect(array_keys($unchecked))->toEqualCanonicalizing([
        'catalog-cartaporte-hazardous-materials',
        'catalog-cartaporte-packaging-types',
        'catalog-cartaporte-weight-units',
        'catalog-neighborhoods',
        'catalog-postal-codes',
        'catalog-products',
        'catalog-units',
        'cfdi-create',
        'cfdi-create-duplicate',
        'cfdi-details',
        'cfdi-details-xml',
        'client-update',
        'csd-register',
        'csd-update',
        'product-search',
        'product-update',
        'retention-cancel',
    ]);
});

it('matches every recorded answer with its schema', function (string $name) {
    $errors = recordedErrors($name);

    if (isset(schemaDifferences()[$name])) {
        expect($errors)->not->toBe([]);

        return;
    }

    expect($errors)->toBe([]);
})->with(fn () => checkedAnswers());

it('keeps the list of differences true', function () {
    foreach (schemaDifferences() as $name => $reason) {
        expect(array_keys(checkedAnswers()))->toContain($name)
            ->and($reason)->not->toBe('')
            ->and(recordedErrors($name))->not->toBe([], "{$name} matches its schema now: remove it from differences.php.");
    }
});
