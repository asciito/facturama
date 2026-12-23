<?php

use Asciito\Facturama\Client;
use Asciito\Facturama\Exceptions\NotImplementedException;
use Asciito\Facturama\Resources\Csds;
use Asciito\Facturama\Tests\FakeTransport;

use function Asciito\Facturama\Tests\spec;
use function Asciito\Facturama\Tests\testConfig;
use function Asciito\Facturama\Tests\thrownBy;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';

/*
| bin/spec scaffold writes, once, the shell of every operation of the spec
| that has no method yet. A shell throws until it is implemented by hand.
*/

/**
 * @return array<string, string> md5 of each file of src/Resources/, by name
 */
function resourceHashes(): array
{
    $hashes = [];

    foreach (glob(dirname(__DIR__).'/src/Resources/*.php') ?: [] as $file) {
        $hashes[basename($file)] = (string) md5_file($file);
    }

    return $hashes;
}

it('throws from a shell with its operation', function () {
    $transport = new FakeTransport([]);
    $exception = thrownBy(fn () => (new Csds(new Client($transport, testConfig())))->find('EKU9003173C9'));

    expect(NotImplementedException::for('Cfdi_Get', 'GET', '/cfdi/{id}')->getMessage())
        ->toBe('Cfdi_Get (GET /cfdi/{id}) is not implemented yet.')
        ->and($exception)->toBeInstanceOf(NotImplementedException::class)
        ->and($exception)->toBeInstanceOf(LogicException::class)
        ->and($exception->getMessage())->toBe('CsdsLite_Get (GET /api-lite/csds/{rfc}) is not implemented yet.')
        ->and($transport->requests)->toBe([]);
});

it('adds nothing when every operation has a method', function () {
    spec();
    $before = resourceHashes();

    $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/bin/spec').' scaffold 2>&1';
    exec($command, $output, $code);

    expect($code)->toBe(0, implode("\n", $output))
        ->and(implode("\n", $output))->toBe('Nothing to add.')
        ->and(resourceHashes())->toBe($before);
});
