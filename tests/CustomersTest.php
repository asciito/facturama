<?php

use Asciito\Facturama\Data\ReceiverValidation;
use Asciito\Facturama\Data\TaxCertificate;
use Asciito\Facturama\Exceptions\ServerException;
use Asciito\Facturama\Exceptions\ValidationException;
use Asciito\Facturama\Facturama;
use Asciito\Facturama\Tests\FakeTransport;

use function Asciito\Facturama\Tests\fixture;
use function Asciito\Facturama\Tests\testConfig;
use function Asciito\Facturama\Tests\thrownBy;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';

it('validates a receiver against the sat', function () {
    $transport = new FakeTransport([
        FakeTransport::fixture('customer-validate'),
        FakeTransport::fixture('customer-validate-mismatch'),
    ]);
    $customers = (new Facturama($transport, testConfig()))->customers();

    $valid = $customers->validate('EKU9003173C9', 'ESCUELA KEMPER URGATE', '42501', '601');
    $mismatch = $customers->validate('EKU9003173C9', 'OTRO NOMBRE', '64000', '612');

    expect($valid)->toEqual(new ReceiverValidation(existRfc: true, matchName: true, matchZipCode: true, matchFiscalRegime: true, isValid: true))
        ->and($mismatch)->toEqual(new ReceiverValidation(existRfc: true, matchName: false, matchZipCode: false, matchFiscalRegime: false, isValid: false))
        ->and($transport->sent()[0])->toBe('POST /customers/validate')
        ->and($transport->requests[0]->json)->toBe([
            'Rfc' => 'EKU9003173C9',
            'Name' => 'ESCUELA KEMPER URGATE',
            'ZipCode' => '42501',
            'FiscalRegime' => '601',
        ]);
});

it('reads a tax certificate pdf', function () {
    $transport = new FakeTransport([FakeTransport::fixture('customer-tax-certificate')]);

    $certificate = (new Facturama($transport, testConfig()))->customers()->readTaxCertificate("%PDF-1.4\n");

    expect($certificate)->toEqual(new TaxCertificate(
        rfc: 'URE180429TM6',
        taxName: 'UNIVERSIDAD ROBOTICA ESPAÑOLA',
        taxRegimeCode: '601',
        zipCode: '86991',
        status: 'ACTIVO',
        email: null,
    ))
        ->and($transport->sent())->toBe(['POST /cif'])
        ->and($transport->requests[0]->json)->toBe(['CifBase64' => base64_encode("%PDF-1.4\n"), 'Type' => '0']);
});

it('creates, finds, updates and deletes a customer', function () {
    $transport = new FakeTransport([
        FakeTransport::fixture('client-create'),
        FakeTransport::fixture('client-find'),
        FakeTransport::fixture('client-update'),
        FakeTransport::fixture('client-delete'),
    ]);
    $customers = (new Facturama($transport, testConfig()))->customers();
    $body = ['Rfc' => 'EKU9003173C9', 'Name' => 'ESCUELA KEMPER URGATE', 'CfdiUse' => 'G03', 'Email' => 'a@example.com'];

    $created = $customers->create($body);
    $id = $created['Id'];
    $found = $customers->find($id);
    $customers->update($id, $body);
    $deleted = $customers->delete($id);

    expect($created)->toBe(fixture('client-create')['body'])
        ->and($found)->toBe(fixture('client-find')['body'])
        ->and($deleted)->toBe(fixture('client-delete')['body'])
        ->and($transport->sent())->toBe(['POST /Client', "GET /Client/{$id}", "PUT /Client/{$id}", "DELETE /Client/{$id}"])
        ->and($transport->requests[0]->json)->toBe($body)
        ->and($transport->requests[2]->json)->toBe($body);
});

it('searches and paginates customers', function () {
    $transport = new FakeTransport([
        FakeTransport::fixture('client-search'),
        FakeTransport::fixture('client-paginate'),
        FakeTransport::fixture('client-paginate'),
    ]);
    $customers = (new Facturama($transport, testConfig()))->customers();

    $found = $customers->search('EKU9');
    $page = $customers->paginate();
    $customers->paginate(['start' => 10, 'length' => 5, 'search' => 'kemper', 'orderAsc' => false]);

    expect($found)->toBe(fixture('client-search')['body'])
        ->and($page)->toBe(fixture('client-paginate')['body'])
        ->and($page)->toHaveKeys(['recordsTotal', 'recordsFiltered', 'data'])
        ->and($transport->sent()[0])->toBe('GET /Client?keyword=EKU9')
        ->and($transport->requests[1]->url)->toEndWith('/customers')
        ->and($transport->requests[1]->query)->toMatchArray(['start' => 0, 'length' => 100, 'orderAsc' => 'true'])
        ->and($transport->requests[2]->query)->toMatchArray(['start' => 10, 'length' => 5, 'search' => 'kemper', 'orderAsc' => 'false']);
});

it('reports an unknown customer and an incomplete one', function () {
    $transport = new FakeTransport([
        FakeTransport::fixture('client-find-unknown'),
        FakeTransport::fixture('client-create-invalid'),
    ]);
    $customers = (new Facturama($transport, testConfig()))->customers();

    $unknown = thrownBy(fn () => $customers->find('nope'));
    $invalid = thrownBy(fn () => $customers->create(['Name' => 'x']));

    expect($unknown)->toBeInstanceOf(ValidationException::class)
        ->and($invalid)->toBeInstanceOf(ValidationException::class)
        ->and($transport->requests)->toHaveCount(2);
});

it('asks for the status of an rfc', function () {
    $answer = [
        'Cancelado' => false,
        'MensajeError' => null,
        'Rfc' => 'EKU9003173C9',
        'RfcLocalizado' => true,
        'Subcontratacion' => false,
        'UnidadSNCF' => false,
    ];
    $transport = new FakeTransport([
        FakeTransport::answer($answer),
        FakeTransport::fixture('client-rfc-status-bad'),
        FakeTransport::fixture('client-rfc-status'),
    ]);
    $customers = (new Facturama($transport, testConfig(retries: 0)))->customers();

    $status = $customers->rfcStatus('EKU9003173C9');
    $bad = thrownBy(fn () => $customers->rfcStatus('XX'));
    $server = thrownBy(fn () => $customers->rfcStatus('EKU9003173C9'));

    expect($status)->toBe($answer)
        ->and($bad)->toBeInstanceOf(ValidationException::class)
        ->and($server)->toBeInstanceOf(ServerException::class)
        ->and($transport->sent()[0])->toBe('GET /client/status?rfc=EKU9003173C9');
});
