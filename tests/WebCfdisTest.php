<?php

use Asciito\Facturama\Exceptions\ValidationException;
use Asciito\Facturama\Facturama;
use Asciito\Facturama\Tests\FakeTransport;

use function Asciito\Facturama\Tests\fixture;
use function Asciito\Facturama\Tests\testConfig;
use function Asciito\Facturama\Tests\thrownBy;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';

it('creates, finds and cancels a cfdi of the api web', function () {
    $transport = new FakeTransport([
        FakeTransport::answer(['Id' => 'web-1', 'Status' => 'active'], 201),
        FakeTransport::answer(['Id' => 'web-1', 'Status' => 'active']),
        FakeTransport::answer(['Status' => 'canceled', 'Message' => 'Canceled']),
        FakeTransport::answer(['Status' => 'canceled', 'Message' => 'Canceled']),
    ]);
    $web = (new Facturama($transport, testConfig()))->webCfdis();
    $body = ['CfdiType' => 'I', 'ExpeditionPlace' => '64000', 'Receiver' => ['Rfc' => 'XAXX010101000']];

    $created = $web->create($body);
    $found = $web->find('web-1');
    $canceled = $web->cancel('web-1');
    $web->cancel('web-1', ['type' => 'payroll', 'motive' => '01', 'uuidReplacement' => 'NEW-UUID']);

    expect($created)->toBe(['Id' => 'web-1', 'Status' => 'active'])
        ->and($found)->toBe(['Id' => 'web-1', 'Status' => 'active'])
        ->and($canceled)->toBe(['Status' => 'canceled', 'Message' => 'Canceled'])
        ->and($transport->sent())->toBe([
            'POST /api/3/cfdis',
            'GET /cfdi/web-1?type=issued',
            'DELETE /cfdi/web-1?type=issued&motive=02',
            'DELETE /cfdi/web-1?type=payroll&motive=01&uuidReplacement=NEW-UUID',
        ])
        ->and($transport->requests[0]->json)->toBe($body);
});

it('reports what the api web refuses', function () {
    $transport = new FakeTransport([
        FakeTransport::fixture('web-cfdi-create-invalid'),
        FakeTransport::fixture('web-cfdi-create-no-csd'),
        FakeTransport::fixture('web-cfdi-find-unknown'),
    ]);
    $web = (new Facturama($transport, testConfig()))->webCfdis();

    $invalid = thrownBy(fn () => $web->create([]));
    $noCsd = thrownBy(fn () => $web->create(['CfdiType' => 'I', 'ExpeditionPlace' => '64000', 'Receiver' => []]));
    $unknown = thrownBy(fn () => $web->find('unknown-id'));

    expect($invalid)->toBeInstanceOf(ValidationException::class)
        ->and($noCsd)->toBeInstanceOf(ValidationException::class)
        ->and($noCsd->getMessage())->toContain(fixture('web-cfdi-create-no-csd')['body']['Message'])
        ->and($unknown)->toBeInstanceOf(ValidationException::class)
        ->and($transport->requests)->toHaveCount(3);
});
