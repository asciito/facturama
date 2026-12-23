<?php

use Asciito\Facturama\Data\CatalogItem;
use Asciito\Facturama\Exceptions\ValidationException;
use Asciito\Facturama\Facturama;
use Asciito\Facturama\Resources\Catalogs;
use Asciito\Facturama\Tests\FakeTransport;

use function Asciito\Facturama\Tests\fixture;
use function Asciito\Facturama\Tests\testConfig;
use function Asciito\Facturama\Tests\thrownBy;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';

it('lists a catalog as items with their extra fields', function (Closure $call, string $fixture, string $url) {
    $transport = new FakeTransport([FakeTransport::fixture($fixture)]);

    $items = $call((new Facturama($transport, testConfig()))->catalogs());

    $first = fixture($fixture)['body'][0];
    expect($items)->toHaveCount(count(fixture($fixture)['body']))
        ->each->toBeInstanceOf(CatalogItem::class)
        ->and($items[0]->value)->toBe($first['Value'])
        ->and($items[0]->name)->toBe($first['Name'])
        ->and($items[0]->attributes)->toBe(array_diff_key($first, ['Value' => true, 'Name' => true]))
        ->and($transport->sent())->toBe(["GET /Catalogs/{$url}"]);
})->with([
    'products or services' => [fn (Catalogs $catalogs) => $catalogs->productsOrServices('papel'), 'catalog-products', 'ProductsOrServices?keyword=papel'],
    'units' => [fn (Catalogs $catalogs) => $catalogs->units('libra'), 'catalog-units', 'Units?keyword=libra'],
    'fiscal regimens' => [fn (Catalogs $catalogs) => $catalogs->fiscalRegimens('EKU9003173C9'), 'catalog-fiscal-regimens', 'FiscalRegimens?rfc=EKU9003173C9'],
    'cfdi uses' => [fn (Catalogs $catalogs) => $catalogs->cfdiUses('URE180429TM6'), 'catalog-cfdi-uses', 'CfdiUses?keyword=URE180429TM6'],
    'payment forms' => [fn (Catalogs $catalogs) => $catalogs->paymentForms(), 'catalog-payment-forms', 'PaymentForms'],
    'payment methods' => [fn (Catalogs $catalogs) => $catalogs->paymentMethods(), 'catalog-payment-methods', 'PaymentMethods'],
    'postal codes' => [fn (Catalogs $catalogs) => $catalogs->postalCodes('64000'), 'catalog-postal-codes', 'PostalCodes?keyword=64000'],
    'relation types' => [fn (Catalogs $catalogs) => $catalogs->relationTypes(), 'catalog-relation-types', 'RelationTypes'],
    'currencies' => [fn (Catalogs $catalogs) => $catalogs->currencies(), 'catalog-currencies', 'Currencies'],
]);

it('lists the address catalogs', function (Closure $call, string $fixture, string $url, ?string $extra) {
    $transport = new FakeTransport([FakeTransport::fixture($fixture)]);

    $items = $call((new Facturama($transport, testConfig()))->catalogs());

    $body = fixture($fixture)['body'];
    expect($items)->toHaveCount(count($body))
        ->each->toBeInstanceOf(CatalogItem::class)
        ->and($items[0]->value)->toBe($body[0]['Value'])
        ->and($items[0]->name)->toBe($body[0]['Name'])
        ->and($extra === null ? $items[0]->attributes : $items[0]->attributes[$extra])->toBe($extra === null ? [] : $body[0][$extra])
        ->and($transport->sent())->toBe(["GET /{$url}"]);
})->with([
    'states' => [fn (Catalogs $catalogs) => $catalogs->states('MEX'), 'catalog-states', 'catalogs/States?countryCode=MEX', null],
    'states without a country' => [fn (Catalogs $catalogs) => $catalogs->states(), 'catalog-states', 'catalogs/States', null],
    'municipalities' => [fn (Catalogs $catalogs) => $catalogs->municipalities('JAL'), 'catalog-municipalities', 'catalogs/Municipalities?stateCode=JAL', 'State'],
    'localities' => [fn (Catalogs $catalogs) => $catalogs->localities('JAL'), 'catalog-localities', 'catalogs/Localities?stateCode=JAL', null],
    'neighborhoods' => [fn (Catalogs $catalogs) => $catalogs->neighborhoods('44100'), 'catalog-neighborhoods', 'catalogs/Neighborhoods?postalCode=44100', null],
]);

it('lists the cfdi catalogs that were missing', function (Closure $call, string $fixture, string $url, ?string $extra) {
    $transport = new FakeTransport([FakeTransport::fixture($fixture)]);

    $items = $call((new Facturama($transport, testConfig()))->catalogs());

    $body = fixture($fixture)['body'];
    expect($items)->toHaveCount(count($body))
        ->each->toBeInstanceOf(CatalogItem::class)
        ->and($items[0]->value)->toBe($body[0]['Value'])
        ->and($items[0]->name)->toBe($body[0]['Name'])
        ->and($extra === null ? $items[0]->attributes : $items[0]->attributes[$extra])->toBe($extra === null ? [] : $body[0][$extra])
        ->and($transport->sent())->toBe(["GET /{$url}"]);
})->with([
    'countries' => [fn (Catalogs $catalogs) => $catalogs->countries(), 'catalog-countries', 'Catalogs/Countries', null],
    'countries by keyword' => [fn (Catalogs $catalogs) => $catalogs->countries('mex'), 'catalog-countries', 'Catalogs/Countries?keyword=mex', null],
    'cfdi types' => [fn (Catalogs $catalogs) => $catalogs->cfdiTypes(), 'catalog-cfdi-types', 'Catalogs/CfdiTypes', 'NameId'],
    'name ids' => [fn (Catalogs $catalogs) => $catalogs->nameIds(), 'catalog-name-ids', 'Catalogs/NameIds', 'Type'],
    'banks' => [fn (Catalogs $catalogs) => $catalogs->banks(), 'catalog-banks', 'catalogs/Banks', null],
]);

it('lists the carta porte catalogs', function (Closure $call, string $fixture, string $url, string $valueKey, string $nameKey) {
    $transport = new FakeTransport([FakeTransport::fixture($fixture)]);

    $items = $call((new Facturama($transport, testConfig()))->catalogs());

    $body = fixture($fixture)['body'];
    expect($items)->toHaveCount(count($body))
        ->each->toBeInstanceOf(CatalogItem::class)
        ->and($items[0]->value)->toBe($body[0][$valueKey])
        ->and($items[0]->name)->toBe($body[0][$nameKey])
        ->and($items[0]->attributes)->toBe([])
        ->and($transport->sent())->toBe(["GET /{$url}"]);
})->with([
    'weight units' => [fn (Catalogs $catalogs) => $catalogs->cartaPorteWeightUnits(), 'catalog-cartaporte-weight-units', 'catalogs/cartaporte/ClaveUnidadPeso', 'Clave', 'Descripcion'],
    'packaging types' => [fn (Catalogs $catalogs) => $catalogs->cartaPortePackagingTypes(), 'catalog-cartaporte-packaging-types', 'catalogs/cartaporte/TipoEmbalaje', 'Clave', 'Descripcion'],
    'hazardous materials' => [fn (Catalogs $catalogs) => $catalogs->cartaPorteHazardousMaterials('0004'), 'catalog-cartaporte-hazardous-materials', 'catalogs/cartaporte/MaterialPeligroso?keyword=0004', 'Value', 'Name'],
]);

it('rejects a hazardous materials keyword that is too short', function () {
    $transport = new FakeTransport([FakeTransport::fixture('catalog-cartaporte-hazardous-materials-short-keyword')]);

    $exception = thrownBy(fn () => (new Facturama($transport, testConfig()))->catalogs()->cartaPorteHazardousMaterials('000'));

    expect($exception)->toBeInstanceOf(ValidationException::class);
});
