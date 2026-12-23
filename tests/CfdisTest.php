<?php

use Asciito\Facturama\Data\CfdiDetails;
use Asciito\Facturama\Data\CfdiRequest;
use Asciito\Facturama\Data\CfdiSummary;
use Asciito\Facturama\Data\GlobalInformation;
use Asciito\Facturama\Data\Issuer;
use Asciito\Facturama\Data\Item;
use Asciito\Facturama\Data\Payment;
use Asciito\Facturama\Data\PaymentComplement;
use Asciito\Facturama\Data\Receiver;
use Asciito\Facturama\Data\RelatedDocument;
use Asciito\Facturama\Data\Relation;
use Asciito\Facturama\Data\SatStatus;
use Asciito\Facturama\Data\Tax;
use Asciito\Facturama\Exceptions\ValidationException;
use Asciito\Facturama\Facturama;
use Asciito\Facturama\Tests\FakeTransport;

use function Asciito\Facturama\Tests\fixture;
use function Asciito\Facturama\Tests\testConfig;
use function Asciito\Facturama\Tests\thrownBy;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';

/**
 * An income CFDI with IVA and an ISR retention.
 */
function incomeCfdi(?string $serie = 'F', ?string $identificationNumber = 'PED-000045', ?float $discount = null): CfdiRequest
{
    return new CfdiRequest(
        cfdiType: 'I',
        nameId: '1',
        folio: '000123',
        date: '2026-11-26T12:00:00',
        expeditionPlace: '64000',
        issuer: new Issuer(rfc: 'EKU9003173C9', name: 'ESCUELA KEMPER URGATE', fiscalRegime: '626'),
        receiver: new Receiver(rfc: 'URE180429TM6', name: 'UNIVERSIDAD ROBOTICA ESPAÑOLA', fiscalRegime: '601', taxZipCode: '65000', cfdiUse: 'G03'),
        items: [new Item(
            productCode: '82121503',
            unitCode: 'H87',
            description: 'Impresión de lona 2 x 1 m',
            quantity: 100,
            unitPrice: 10.0,
            subtotal: 1000.0,
            taxObject: '02',
            total: 1147.5,
            taxes: [
                new Tax(name: 'IVA', base: 1000.0, rate: 0.16, total: 160.0),
                new Tax(name: 'ISR', base: 1000.0, rate: 0.0125, total: 12.5, isRetention: true),
            ],
            unit: 'Pieza',
            identificationNumber: $identificationNumber,
            discount: $discount,
        )],
        serie: $serie,
        paymentForm: '03',
        paymentMethod: 'PUE',
    );
}

it('creates a cfdi and returns the stamped xml', function () {
    $transport = new FakeTransport([FakeTransport::fixture('cfdi-create')]);

    $stamped = (new Facturama($transport, testConfig()))->cfdis()->create(incomeCfdi());

    expect($stamped->xml)->toStartWith('<?xml')
        ->and($stamped->id)->toBe('-VrVtBxbkow-sAkkIdj3_A2')
        ->and($stamped->uuid)->toBe('73d9c9eb-8310-4e1f-8f16-c8b88f83687e')
        ->and($stamped->stampedAt)->toBe('2026-12-19T13:44:27')
        ->and($stamped->originalString)->toStartWith('||4.0|F|148696|')
        ->and($stamped->alreadyStamped)->toBeFalse()
        ->and($transport->sent())->toBe(['POST /api-lite/4/cfdis']);
    expect($transport->requests[0]->json)->toBe([
        'NameId' => '1',
        'CfdiType' => 'I',
        'Serie' => 'F',
        'Folio' => '000123',
        'Date' => '2026-11-26T12:00:00',
        'ExpeditionPlace' => '64000',
        'PaymentForm' => '03',
        'PaymentMethod' => 'PUE',
        'Currency' => 'MXN',
        'Exportation' => '01',
        'Issuer' => ['Rfc' => 'EKU9003173C9', 'Name' => 'ESCUELA KEMPER URGATE', 'FiscalRegime' => '626'],
        'Receiver' => [
            'Rfc' => 'URE180429TM6',
            'Name' => 'UNIVERSIDAD ROBOTICA ESPAÑOLA',
            'FiscalRegime' => '601',
            'TaxZipCode' => '65000',
            'CfdiUse' => 'G03',
        ],
        'Items' => [[
            'ProductCode' => '82121503',
            'IdentificationNumber' => 'PED-000045',
            'Description' => 'Impresión de lona 2 x 1 m',
            'UnitCode' => 'H87',
            'Unit' => 'Pieza',
            'UnitPrice' => 10.0,
            'Quantity' => 100.0,
            'Subtotal' => 1000.0,
            'TaxObject' => '02',
            'Taxes' => [
                ['Name' => 'IVA', 'Base' => 1000.0, 'Rate' => 0.16, 'Total' => 160.0, 'IsRetention' => false, 'IsFederalTax' => true],
                ['Name' => 'ISR', 'Base' => 1000.0, 'Rate' => 0.0125, 'Total' => 12.5, 'IsRetention' => true, 'IsFederalTax' => true],
            ],
            'Total' => 1147.5,
        ]],
    ]);
});

it('returns the cfdi already stamped for a repeated folio and date', function () {
    $transport = new FakeTransport([FakeTransport::fixture('cfdi-create-duplicate')]);

    $stamped = (new Facturama($transport, testConfig()))->cfdis()->create(incomeCfdi());

    expect($stamped->alreadyStamped)->toBeTrue()
        ->and($stamped->id)->toBe('i-HaTJzvp-brrnXEOdd4WA2')
        ->and($stamped->uuid)->toBe('8b15a85e-9ae8-4184-8054-ea41574f3068')
        ->and($stamped->xml)->toStartWith('<?xml')
        ->and($transport->requests)->toHaveCount(1);
});

it('leaves out the fields without a value', function () {
    $body = incomeCfdi(serie: null, identificationNumber: null)->toArray();

    expect($body)->not->toHaveKeys(['Serie', 'LogoUrl'])
        ->and($body['Items'][0])->not->toHaveKeys(['Discount', 'IdentificationNumber'])
        ->and(incomeCfdi(discount: 50.0)->toArray()['Items'][0]['Discount'])->toBe(50.0);
});

it('leaves the taxes out of a concept that is not subject to tax', function () {
    $item = new Item(
        productCode: '82121503',
        unitCode: 'H87',
        description: 'Impresión de lona 2 x 1 m',
        quantity: 1,
        unitPrice: 850.0,
        subtotal: 850.0,
        taxObject: '01',
        total: 850.0,
    );

    expect($item->toArray())->toHaveKey('TaxObject', '01')->not->toHaveKey('Taxes');
});

it('finds a cfdi with its status', function () {
    $transport = new FakeTransport([FakeTransport::fixture('cfdi-find'), FakeTransport::fixture('cfdi-find-cancelled')]);
    $cfdis = (new Facturama($transport, testConfig()))->cfdis();

    $active = $cfdis->find('i-HaTJzvp-brrnXEOdd4WA2');
    $canceled = $cfdis->find('-VrVtBxbkow-sAkkIdj3_A2');

    expect($active)->toEqual(new CfdiDetails(
        id: 'i-HaTJzvp-brrnXEOdd4WA2',
        status: 'active',
        serie: 'F',
        folio: '282479',
        date: '2026-12-19T13:38:47',
        total: 1147.5,
        uuid: '8b15a85e-9ae8-4184-8054-ea41574f3068',
    ))
        ->and($active->isCanceled())->toBeFalse()
        ->and($canceled->isCanceled())->toBeTrue()
        ->and($canceled->uuid)->toBe('73d9c9eb-8310-4e1f-8f16-c8b88f83687e')
        ->and($transport->sent())->toBe([
            'GET /api-lite/cfdis/i-HaTJzvp-brrnXEOdd4WA2',
            'GET /api-lite/cfdis/-VrVtBxbkow-sAkkIdj3_A2',
        ]);
});

it('finds a cfdi by folio before retrying a timed out request', function () {
    $transport = new FakeTransport([FakeTransport::fixture('cfdi-search-folio')]);

    $summary = (new Facturama($transport, testConfig()))->cfdis()->findByFolio('EKU9003173C9', '282479', 'F');

    expect($summary)->toEqual(new CfdiSummary(
        id: 'i-HaTJzvp-brrnXEOdd4WA2',
        serie: 'F',
        folio: '282479',
        uuid: '8b15a85e-9ae8-4184-8054-ea41574f3068',
        status: 'active',
        isActive: true,
        total: 1147.5,
        rfc: 'URE180429TM6',
        rfcIssuer: 'EKU9003173C9',
    ))
        ->and($transport->sent())->toBe(['GET /cfdi?type=issuedLite&folioStart=282479&folioEnd=282479&rfcIssuer=EKU9003173C9']);
});

it('finds nothing for a folio that was not stamped', function () {
    $transport = new FakeTransport([FakeTransport::fixture('cfdi-search-none')]);

    expect((new Facturama($transport, testConfig()))->cfdis()->findByFolio('EKU9003173C9', '999999'))->toBeNull();
});

it('ignores a search result with another folio or serie', function () {
    $transport = new FakeTransport(array_fill(0, 3, FakeTransport::fixture('cfdi-search-folio')));
    $cfdis = (new Facturama($transport, testConfig()))->cfdis();

    expect($cfdis->findByFolio('EKU9003173C9', '28247'))->toBeNull()
        ->and($cfdis->findByFolio('EKU9003173C9', '282479', 'A'))->toBeNull()
        ->and($cfdis->findByFolio('EKU9003173C9', '282479')?->id)->toBe('i-HaTJzvp-brrnXEOdd4WA2');
});

it('downloads the pdf and the xml decoded', function () {
    $transport = new FakeTransport([FakeTransport::fixture('cfdi-pdf'), FakeTransport::fixture('cfdi-xml')]);
    $cfdis = (new Facturama($transport, testConfig()))->cfdis();

    $pdf = $cfdis->pdf('i-HaTJzvp-brrnXEOdd4WA2');
    $xml = $cfdis->xml('i-HaTJzvp-brrnXEOdd4WA2');

    expect($pdf->contentType)->toBe('pdf')
        ->and($pdf->content)->toStartWith('%PDF')
        ->and($xml->contentType)->toBe('xml')
        ->and($xml->content)->toStartWith('<?xml')
        ->and($transport->sent())->toBe([
            'GET /cfdi/pdf/issuedLite/i-HaTJzvp-brrnXEOdd4WA2',
            'GET /cfdi/xml/issuedLite/i-HaTJzvp-brrnXEOdd4WA2',
        ]);
});

it('cancels a cfdi with a motive and replacement uuid', function () {
    $transport = new FakeTransport([FakeTransport::fixture('cfdi-cancel')]);

    $result = (new Facturama($transport, testConfig()))->cfdis()
        ->cancel('-VrVtBxbkow-sAkkIdj3_A2', '01', '8b15a85e-9ae8-4184-8054-ea41574f3068');

    expect($result->status)->toBe('canceled')
        ->and($result->message)->toBe('Solicitud de cancelación recibida.')
        ->and($result->isCancelable)->toBe('Cancelable sin aceptacion')
        ->and($result->uuid)->toBe('73d9c9eb-8310-4e1f-8f16-c8b88f83687e')
        ->and($result->requestDate)->toBe('2026-12-19T13:44:28')
        ->and($result->cancelationDate)->toBe('2026-12-19T13:44:28')
        ->and($result->acknowledgementXml)->toStartWith('<?xml')
        ->and($transport->sent())->toBe([
            'DELETE /api-lite/cfdis/-VrVtBxbkow-sAkkIdj3_A2?motive=01&uuidReplacement=8b15a85e-9ae8-4184-8054-ea41574f3068',
        ]);
});

it('refuses an unknown motive or a wrong replacement before calling', function (string $motive, ?string $replacementUuid) {
    $transport = new FakeTransport([]);

    expect(fn () => (new Facturama($transport, testConfig()))->cfdis()->cancel('-VrVtBxbkow-sAkkIdj3_A2', $motive, $replacementUuid))
        ->toThrow(InvalidArgumentException::class)
        ->and($transport->requests)->toBe([]);
})->with([
    'an unknown motive' => ['09', null],
    'motive 01 without a replacement' => ['01', null],
    'motive 02 with a replacement' => ['02', '8b15a85e-9ae8-4184-8054-ea41574f3068'],
]);

it('downloads the cancellation acknowledgement', function () {
    $transport = new FakeTransport([FakeTransport::fixture('cfdi-cancellation-ack')]);

    $acknowledgement = (new Facturama($transport, testConfig()))->cfdis()->cancellationAck('-VrVtBxbkow-sAkkIdj3_A2');

    expect($acknowledgement->contentType)->toBe('pdf')
        ->and($acknowledgement->content)->toStartWith('%PDF')
        ->and($transport->sent())->toBe(['GET /acuse/pdf/issuedLite/-VrVtBxbkow-sAkkIdj3_A2']);
});

it('asks the sat status of a cfdi', function () {
    $transport = new FakeTransport([FakeTransport::fixture('cfdi-status')]);

    $status = (new Facturama($transport, testConfig()))->cfdis()
        ->status('73d9c9eb-8310-4e1f-8f16-c8b88f83687e', 'EKU9003173C9', 'URE180429TM6', '1147.50');

    expect($status)->toEqual(new SatStatus(
        status: 'Vigente',
        isCancelable: 'Cancelable con aceptación',
        uuid: '73d9c9eb-8310-4e1f-8f16-c8b88f83687e',
    ))
        ->and($transport->sent())->toBe([
            'GET /cfdi/status?uuid=73d9c9eb-8310-4e1f-8f16-c8b88f83687e&issuerRfc=EKU9003173C9&receiverRfc=URE180429TM6&total=1147.50',
        ]);
});

/**
 * A CFDI of any type, with the fields each test adds.
 */
function exampleCfdi(string $cfdiType, string $nameId, string $serie, string $folio, Receiver $receiver, mixed ...$fields): CfdiRequest
{
    return new CfdiRequest(...[
        'cfdiType' => $cfdiType,
        'nameId' => $nameId,
        'folio' => $folio,
        'date' => '2026-11-26T12:35:00',
        'expeditionPlace' => '64000',
        'issuer' => new Issuer(rfc: 'EKU9003173C9', name: 'ESCUELA KEMPER URGATE', fiscalRegime: '601'),
        'receiver' => $receiver,
        'serie' => $serie,
        ...$fields,
    ]);
}

it('sends a payment complement without items', function () {
    $transport = new FakeTransport([FakeTransport::fixture('cfdi-create')]);
    $payment = exampleCfdi('P', '14', 'P', '311',
        new Receiver(rfc: 'CACX7605101P8', name: 'XOCHILT CASAS CHAVEZ', fiscalRegime: '612', taxZipCode: '64100', cfdiUse: 'CP01'),
        paymentComplement: new PaymentComplement(payments: [new Payment(
            date: '2026-11-26T12:20:00',
            paymentForm: '03',
            amount: 493.0,
            operationNumber: 'SPEI-88231',
            relatedDocuments: [new RelatedDocument(
                uuid: 'UUID-DE-LA-FACTURA-PPD',
                serie: 'F',
                folio: '1025',
                partialityNumber: 1,
                previousBalanceAmount: 986.0,
                amountPaid: 493.0,
                impSaldoInsoluto: 493.0,
                taxObject: '02',
                taxes: [new Tax(name: 'IVA', base: 425.0, rate: 0.16, total: 68.0)],
            )],
        )]),
    );

    (new Facturama($transport, testConfig()))->cfdis()->create($payment);

    expect($transport->requests[0]->json)->toBe([
        'NameId' => '14',
        'CfdiType' => 'P',
        'Serie' => 'P',
        'Folio' => '311',
        'Date' => '2026-11-26T12:35:00',
        'ExpeditionPlace' => '64000',
        'Exportation' => '01',
        'Issuer' => ['Rfc' => 'EKU9003173C9', 'Name' => 'ESCUELA KEMPER URGATE', 'FiscalRegime' => '601'],
        'Receiver' => ['Rfc' => 'CACX7605101P8', 'Name' => 'XOCHILT CASAS CHAVEZ', 'FiscalRegime' => '612', 'TaxZipCode' => '64100', 'CfdiUse' => 'CP01'],
        'Complemento' => [
            'Payments' => [[
                'Date' => '2026-11-26T12:20:00',
                'PaymentForm' => '03',
                'Currency' => 'MXN',
                'Amount' => 493.0,
                'OperationNumber' => 'SPEI-88231',
                'RelatedDocuments' => [[
                    'Uuid' => 'UUID-DE-LA-FACTURA-PPD',
                    'Serie' => 'F',
                    'Folio' => '1025',
                    'Currency' => 'MXN',
                    'EquivalenceDocRel' => 1.0,
                    'PartialityNumber' => 1,
                    'PreviousBalanceAmount' => 986.0,
                    'AmountPaid' => 493.0,
                    'ImpSaldoInsoluto' => 493.0,
                    'TaxObject' => '02',
                    'Taxes' => [['Name' => 'IVA', 'Base' => 425.0, 'Rate' => 0.16, 'Total' => 68.0, 'IsRetention' => false]],
                ]],
            ]],
        ],
    ]);
});

it('leaves the taxes out of a related document that has none', function () {
    $document = new RelatedDocument(
        uuid: 'UUID-DE-LA-FACTURA-PPD',
        partialityNumber: 1,
        previousBalanceAmount: 1000.0,
        amountPaid: 1000.0,
        impSaldoInsoluto: 0.0,
        taxObject: '01',
    );

    expect($document->toArray())
        ->toHaveKey('TaxObject', '01')
        ->not->toHaveKey('Taxes');
});

it('sends the global information of a global invoice', function () {
    $global = exampleCfdi('I', '1', 'G', '11',
        new Receiver(rfc: 'XAXX010101000', name: 'PUBLICO EN GENERAL', fiscalRegime: '616', taxZipCode: '64000', cfdiUse: 'S01'),
        paymentForm: '01',
        paymentMethod: 'PUE',
        globalInformation: new GlobalInformation(periodicity: '04', months: '11', year: '2026'),
    );

    $body = $global->toArray();

    expect($body['GlobalInformation'])->toBe(['Periodicity' => '04', 'Months' => '11', 'Year' => '2026'])
        ->and($body)->toHaveKeys(['Items', 'PaymentForm', 'PaymentMethod', 'Currency'])
        ->and($body)->not->toHaveKeys(['Relations', 'Complemento']);
});

it('relates a credit note to its invoices', function () {
    $creditNote = exampleCfdi('E', '2', 'NC', '7',
        new Receiver(rfc: 'CACX7605101P8', name: 'XOCHILT CASAS CHAVEZ', fiscalRegime: '612', taxZipCode: '64100', cfdiUse: 'G02'),
        paymentForm: '03',
        paymentMethod: 'PUE',
        relations: new Relation(type: '01', cfdis: ['UUID-DE-LA-FACTURA-DE-ORIGEN']),
    );

    $body = $creditNote->toArray();

    expect($body['Relations'])->toBe(['Type' => '01', 'Cfdis' => [['Uuid' => 'UUID-DE-LA-FACTURA-DE-ORIGEN']]])
        ->and($body)->not->toHaveKeys(['GlobalInformation', 'Complemento']);
});

it('reads the v4 details and the xml of a cfdi', function () {
    $transport = new FakeTransport([
        FakeTransport::fixture('cfdi-details'),
        FakeTransport::fixture('cfdi-details-xml'),
        FakeTransport::fixture('cfdi-details-unknown'),
    ]);
    $cfdis = (new Facturama($transport, testConfig()))->cfdis();

    $details = $cfdis->details('abc123');
    $xml = $cfdis->detailsXml('abc123');
    $unknown = thrownBy(fn () => $cfdis->details('unknown-id'));

    expect($details)->toBe(fixture('cfdi-details')['body'])
        ->and($xml)->toBe(fixture('cfdi-details-xml')['body'])
        ->and($xml)->toHaveKeys(['Uuid', 'XmlBase64'])
        ->and($unknown)->toBeInstanceOf(ValidationException::class)
        ->and($transport->sent())->toBe([
            'GET /api-lite/4/cfdis/abc123',
            'GET /api-lite/4/cfdis/xml/abc123',
            'GET /api-lite/4/cfdis/unknown-id',
        ]);
});

it('sends a cfdi by email', function () {
    $transport = new FakeTransport(array_fill(0, 2, FakeTransport::answer(['success' => true, 'message' => 'Sent'])));
    $cfdis = (new Facturama($transport, testConfig()))->cfdis();

    $default = $cfdis->sendByEmail('abc123', 'client@example.com');
    $cfdis->sendByEmail('abc123', 'client@example.com', ['CfdiType' => 'issued', 'Subject' => 'Your invoice', 'Comments' => 'Thanks']);

    [$first, $second] = $transport->requests;

    expect($default)->toBe(['success' => true, 'message' => 'Sent'])
        ->and($first->method)->toBe('POST')
        ->and($first->url)->toBe('https://apisandbox.facturama.mx/Cfdi')
        ->and($first->json)->toBe([])
        ->and($first->query)->toMatchArray(['CfdiType' => 'issuedLite', 'CfdiId' => 'abc123', 'Email' => 'client@example.com'])
        ->and($second->query)->toMatchArray(['CfdiType' => 'issued', 'Subject' => 'Your invoice', 'Comments' => 'Thanks']);
});
