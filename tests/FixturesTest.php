<?php

use function Asciito\Facturama\Tests\fixture;

require_once __DIR__.'/Helpers.php';

/*
| This repository is public: a fixture never carries a secret nor the data of
| a real person or company, not even inside a file in base64.
*/

/**
 * The public test RFCs of the SAT, and the one of its test stamping provider.
 */
const TEST_RFCS = ['EKU9003173C9', 'URE180429TM6', 'XIA190128J61', 'CACX7605101P8', 'XAXX010101000', 'XEXX010101000', 'SPR190613I52'];

/**
 * Every value of a fixture by its path, with the base64 ones decoded.
 *
 * @return array<string, string>
 */
function fixtureValues(mixed $value, string $path = ''): array
{
    if (is_array($value)) {
        $values = [];

        foreach ($value as $key => $child) {
            $values += fixtureValues($child, "{$path}.{$key}");
        }

        return $values;
    }

    $text = is_scalar($value) ? (string) $value : '';
    $decoded = strlen($text) >= 60 ? base64_decode($text, true) : false;

    return [$path => $decoded !== false && mb_check_encoding($decoded, 'UTF-8') ? $decoded : $text];
}

/**
 * @return list<string>
 */
function fixtureNames(): array
{
    return array_map(fn (string $file) => basename($file, '.json'), glob(__DIR__.'/Fixtures/*.json') ?: []);
}

it('keeps secrets and real data out of the fixtures', function (string $name) {
    $values = fixtureValues(fixture($name)['body']);
    $text = implode("\n", $values);

    $secrets = array_filter(
        $values,
        fn (string $value, string $path) => $value !== '' && preg_match('/authorization|password|private.?key|cookie|token/i', $path) === 1,
        ARRAY_FILTER_USE_BOTH,
    );
    preg_match_all('/[\w.+-]+@([\w-]+\.[\w.-]+)/', $text, $emails);
    preg_match_all('/\b[A-ZÑ&]{3,4}\d{6}[A-Z\d]{3}\b/u', $text, $rfcs);

    expect($secrets)->toBe([])
        ->and($text)->not->toMatch('/PRIVATE KEY|Authorization|\bBasic [A-Za-z0-9+\/=]{8,}/')
        ->and(array_values(array_diff($emails[1], ['example.com'])))->toBe([])
        ->and(array_values(array_diff($rfcs[0], TEST_RFCS)))->toBe([]);
})->with(fixtureNames());
