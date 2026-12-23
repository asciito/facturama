<?php

use Asciito\Facturama\Exceptions\ValidationException;
use Asciito\Facturama\Facturama;
use Asciito\Facturama\Tests\FakeTransport;

use function Asciito\Facturama\Tests\fixture;
use function Asciito\Facturama\Tests\testConfig;
use function Asciito\Facturama\Tests\thrownBy;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';

it('lists, creates and updates branch offices', function () {
    $branchOffice = ['Name' => 'Matriz', 'Description' => 'Sucursal matriz', 'Address' => ['Street' => 'Av. Uno', 'ZipCode' => '64000']];
    $listed = [['Id' => 'bo-1', ...$branchOffice, 'IsDefault' => true]];
    $transport = new FakeTransport([
        FakeTransport::answer($listed),
        FakeTransport::answer(['Id' => 'bo-2', ...$branchOffice]),
        FakeTransport::answer('', 204),
    ]);
    $branchOffices = (new Facturama($transport, testConfig()))->branchOffices();

    $all = $branchOffices->all();
    $created = $branchOffices->create($branchOffice);
    $branchOffices->update('bo-2', $branchOffice);

    expect($all)->toBe($listed)
        ->and($created)->toBe(['Id' => 'bo-2', ...$branchOffice])
        ->and($transport->sent())->toBe([
            'GET /api/branchOffice',
            'POST /api/branchOffice',
            'PUT /api/branchOffice?id=bo-2',
        ])
        ->and($transport->requests[1]->json)->toBe($branchOffice)
        ->and($transport->requests[2]->json)->toBe($branchOffice);
});

it('creates, lists and deletes a serie', function () {
    $transport = new FakeTransport([
        FakeTransport::fixture('serie-create'),
        FakeTransport::fixture('series'),
        FakeTransport::fixture('serie-delete'),
    ]);
    $branchOffices = (new Facturama($transport, testConfig()))->branchOffices();

    $created = $branchOffices->createSerie('bo-1', 'CT2', 'Test serie', 1);
    $series = $branchOffices->series('bo-1');
    $deleted = $branchOffices->deleteSerie('bo-1', 'CT2');

    expect($created)->toBe(fixture('serie-create')['body'])
        ->and($series)->toBe(fixture('series')['body'])
        ->and($deleted)->toBe(fixture('serie-delete')['body'])
        ->and($transport->sent())->toBe(['POST /serie/bo-1', 'GET /serie/bo-1', 'DELETE /serie/bo-1/CT2'])
        ->and($transport->requests[0]->json)->toBe(['IdBranchOffice' => 'bo-1', 'Name' => 'CT2', 'Description' => 'Test serie', 'Folio' => 1]);
});

it('reports a repeated serie and an unknown one', function () {
    $transport = new FakeTransport([
        FakeTransport::fixture('serie-create-duplicate'),
        FakeTransport::fixture('serie-delete-unknown'),
    ]);
    $branchOffices = (new Facturama($transport, testConfig()))->branchOffices();

    $repeated = thrownBy(fn () => $branchOffices->createSerie('bo-1', 'CT2'));
    $unknown = thrownBy(fn () => $branchOffices->deleteSerie('bo-1', 'CT9'));

    expect($repeated)->toBeInstanceOf(ValidationException::class)
        ->and($repeated->getMessage())->toBe('Ya Existe esa Serie en esta sucursal')
        ->and($unknown)->toBeInstanceOf(ValidationException::class)
        ->and($transport->sent())->toBe(['POST /serie/bo-1', 'DELETE /serie/bo-1/CT9'])
        ->and($transport->requests[0]->json)->toBe(['IdBranchOffice' => 'bo-1', 'Name' => 'CT2']);
});

it('lists the branch offices the sandbox answers', function () {
    $transport = new FakeTransport([FakeTransport::fixture('branch-offices')]);

    $all = (new Facturama($transport, testConfig()))->branchOffices()->all();

    expect($all)->toBe(fixture('branch-offices')['body'])
        ->and($all)->not->toBeEmpty();
});
