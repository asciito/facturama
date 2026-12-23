<?php

use Asciito\Facturama\Data\File;
use Asciito\Facturama\Exceptions\ValidationException;
use Asciito\Facturama\Facturama;
use Asciito\Facturama\Tests\FakeTransport;

use function Asciito\Facturama\Tests\fixture;
use function Asciito\Facturama\Tests\testConfig;
use function Asciito\Facturama\Tests\thrownBy;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';

it('creates, finds, cancels and downloads a retention', function () {
    $transport = new FakeTransport([
        FakeTransport::answer(['Id' => 'ret-1', 'Folio' => '1'], 201),
        FakeTransport::answer(['Id' => 'ret-1', 'Folio' => '1']),
        FakeTransport::answer(['Status' => 'canceled']),
        FakeTransport::answer(['Status' => 'canceled']),
        FakeTransport::answer([
            'ContentEncoding' => 'base64', 'ContentType' => 'application/pdf', 'ContentLength' => 4, 'Content' => base64_encode('%PDF'),
        ]),
    ]);
    $retentions = (new Facturama($transport, testConfig()))->retentions();
    $body = ['FechaExp' => '2026-12-22T10:00:00', 'CveRetenc' => '14', 'LugarExpRetenc' => '64000'];

    $created = $retentions->create($body);
    $found = $retentions->find('ret-1');
    $canceled = $retentions->cancel('ret-1');
    $retentions->cancel('ret-1', ['motive' => '01', 'uuidReplacement' => 'NEW-UUID']);
    $file = $retentions->download('ret-1', 'pdf');

    expect($created)->toBe(['Id' => 'ret-1', 'Folio' => '1'])
        ->and($found)->toBe(['Id' => 'ret-1', 'Folio' => '1'])
        ->and($canceled)->toBe(['Status' => 'canceled'])
        ->and($file)->toBeInstanceOf(File::class)
        ->and($file->contentType)->toBe('application/pdf')
        ->and($file->content)->toBe('%PDF')
        ->and($transport->sent())->toBe([
            'POST /api/2/retenciones',
            'GET /Retenciones/ret-1',
            'DELETE /Retenciones/ret-1?motive=02',
            'DELETE /Retenciones/ret-1?motive=01&uuidReplacement=NEW-UUID',
            'GET /api/retenciones/ret-1/pdf',
        ])
        ->and($transport->requests[0]->json)->toBe($body);
});

it('reports an unknown retention', function () {
    $transport = new FakeTransport([
        FakeTransport::fixture('retention-find-unknown'),
        FakeTransport::fixture('retention-download-unknown'),
    ]);
    $retentions = (new Facturama($transport, testConfig()))->retentions();

    $find = thrownBy(fn () => $retentions->find('unknown-id'));
    $download = thrownBy(fn () => $retentions->download('unknown-id', 'pdf'));

    expect($find)->toBeInstanceOf(ValidationException::class)
        ->and($download)->toBeInstanceOf(ValidationException::class)
        ->and($transport->requests)->toHaveCount(2);
});

it('creates, finds, downloads and cancels a retention as the sandbox answers', function () {
    $transport = new FakeTransport([
        FakeTransport::fixture('retention-create'),
        FakeTransport::fixture('retention-find'),
        FakeTransport::fixture('retention-download'),
        FakeTransport::fixture('retention-cancel'),
    ]);
    $retentions = (new Facturama($transport, testConfig()))->retentions();
    $id = fixture('retention-create')['body']['Id'];

    $created = $retentions->create(['CveRetenc' => '25']);
    $found = $retentions->find($id);
    $file = $retentions->download($id, 'xml');
    $canceled = $retentions->cancel($id);

    expect($created)->toBe(fixture('retention-create')['body'])
        ->and($found)->toBe(fixture('retention-find')['body'])
        ->and($file->contentType)->toBe(fixture('retention-download')['body']['ContentType'])
        ->and($file->content)->not->toBe('')
        ->and($canceled)->toBe(fixture('retention-cancel')['body'])
        ->and($canceled['Status'])->toBe('201');
});
