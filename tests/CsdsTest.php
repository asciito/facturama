<?php

use Asciito\Facturama\Data\Csd;
use Asciito\Facturama\Exceptions\NotImplementedException;
use Asciito\Facturama\Facturama;
use Asciito\Facturama\Resources\Csds;
use Asciito\Facturama\Tests\FakeTransport;

use function Asciito\Facturama\Tests\testConfig;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';

function sandboxCsd(): Csd
{
    return new Csd(rfc: 'EKU9003173C9', certificate: 'Y2VydA==', privateKey: 'a2V5', privateKeyPassword: '12345678a');
}

it('registers the csd of an rfc', function () {
    $transport = new FakeTransport([FakeTransport::fixture('csd-register')]);

    (new Facturama($transport, testConfig()))->csds()->register(sandboxCsd());

    expect($transport->sent())->toBe(['POST /api-lite/csds'])
        ->and($transport->requests[0]->json)->toBe([
            'Rfc' => 'EKU9003173C9',
            'Certificate' => 'Y2VydA==',
            'PrivateKey' => 'a2V5',
            'PrivateKeyPassword' => '12345678a',
        ]);
});

it('takes an unchanged csd as updated', function () {
    $transport = new FakeTransport([FakeTransport::fixture('csd-update')]);

    (new Facturama($transport, testConfig()))->csds()->update(sandboxCsd());

    expect($transport->sent())->toBe(['PUT /api-lite/csds/EKU9003173C9'])
        ->and($transport->requests[0]->json)->toHaveKey('Rfc', 'EKU9003173C9');
});

it('deletes the csd of an rfc', function () {
    $transport = new FakeTransport([FakeTransport::answer()]);

    (new Facturama($transport, testConfig()))->csds()->delete('EKU9003173C9');

    expect($transport->sent())->toBe(['DELETE /api-lite/csds/EKU9003173C9']);
});

it('keeps the csd out of the stack traces', function (string $method) {
    $csd = (new ReflectionMethod(Csds::class, $method))->getParameters()[0];
    $data = array_filter(
        (new ReflectionMethod(Csd::class, '__construct'))->getParameters(),
        fn (ReflectionParameter $parameter) => $parameter->getAttributes(SensitiveParameter::class) !== [],
    );

    expect($csd->getAttributes(SensitiveParameter::class))->toHaveCount(1)
        ->and(array_values(array_map(fn (ReflectionParameter $parameter) => $parameter->getName(), $data)))->toBe(['privateKey', 'privateKeyPassword']);
})->with(['register', 'update']);

it('has no way to read a stored csd', function () {
    $methods = array_map(
        fn (ReflectionMethod $method) => $method->getName(),
        (new ReflectionClass(Csds::class))->getMethods(ReflectionMethod::IS_PUBLIC),
    );

    $transport = new FakeTransport([]);
    $csds = (new Facturama($transport, testConfig()))->csds();

    expect(array_values(array_diff($methods, ['__construct'])))->toBe(['register', 'update', 'delete', 'all', 'find'])
        ->and(fn () => $csds->all())->toThrow(NotImplementedException::class)
        ->and(fn () => $csds->find('EKU9003173C9'))->toThrow(NotImplementedException::class)
        ->and($transport->requests)->toBe([]);
});
