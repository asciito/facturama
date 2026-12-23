<?php

namespace Asciito\Facturama\Tests;

use Asciito\Facturama\Config;
use Closure;
use PHPUnit\Framework\SkippedWithMessageException;
use RuntimeException;
use Throwable;

/*
| Shared by every test file through require_once. The fixtures are sandbox
| answers: {"status": <code>, "body": <body>}. The functions live in a
| namespace because Pest already declares a global fixture(); test files
| import them with `use function`.
*/

/**
 * @return array{status: int, body: mixed}
 */
function fixture(string $name): array
{
    $contents = file_get_contents(__DIR__."/Fixtures/{$name}.json");

    if ($contents === false) {
        throw new RuntimeException("Missing fixture {$name}.");
    }

    /** @var array{status: int, body: mixed} */
    return json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
}

/**
 * The OpenAPI spec of Facturama. It is not in the repository, so the test that
 * asks for it is skipped until it is downloaded: tests never download it.
 *
 * @return array<string, mixed>
 */
function spec(): array
{
    $file = dirname(__DIR__).'/spec/openapi.json';

    if (! is_file($file)) {
        throw new SkippedWithMessageException('spec/openapi.json is missing: run bin/spec fetch.');
    }

    /** @var array<string, mixed> */
    return json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * The exception a call throws, to assert on its fields.
 *
 * @param  Closure(): mixed  $call
 */
function thrownBy(Closure $call): Throwable
{
    try {
        $call();
    } catch (Throwable $exception) {
        return $exception;
    }

    throw new RuntimeException('The call did not throw.');
}

function testConfig(bool $sandbox = true, int $retries = 2): Config
{
    return new Config(user: 'api-user', password: 'api-secret', sandbox: $sandbox, retries: $retries, retryDelayMs: 0);
}
