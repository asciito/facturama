<?php

use Asciito\Facturama\Exceptions\ServerException;
use Asciito\Facturama\Exceptions\ValidationException;
use Asciito\Facturama\Facturama;
use Asciito\Facturama\Tests\FakeTransport;

use function Asciito\Facturama\Tests\fixture;
use function Asciito\Facturama\Tests\testConfig;
use function Asciito\Facturama\Tests\thrownBy;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';

it('creates, finds, updates and deletes a product', function () {
    $transport = new FakeTransport([
        FakeTransport::fixture('product-create'),
        FakeTransport::fixture('product-find'),
        FakeTransport::fixture('product-update'),
        FakeTransport::fixture('product-delete'),
    ]);
    $products = (new Facturama($transport, testConfig()))->products();
    $body = ['Unit' => 'Pieza', 'Name' => 'Test Lona', 'Description' => 'Test Lona grande', 'Price' => 150.0];

    $created = $products->create($body);
    $id = $created['Id'];
    $found = $products->find($id);
    $products->update($id, $body);
    $deleted = $products->delete($id);

    expect($created)->toBe(fixture('product-create')['body'])
        ->and($found)->toBe(fixture('product-find')['body'])
        ->and($deleted)->toBe(fixture('product-delete')['body'])
        ->and($transport->sent())->toBe(['POST /Product', "GET /Product/{$id}", "PUT /Product/{$id}", "DELETE /Product/{$id}"])
        ->and($transport->requests[0]->json)->toBe($body)
        ->and($transport->requests[2]->json)->toBe($body);
});

it('searches and paginates products', function () {
    $transport = new FakeTransport([
        FakeTransport::fixture('product-search'),
        FakeTransport::fixture('product-paginate'),
        FakeTransport::fixture('product-paginate'),
    ]);
    $products = (new Facturama($transport, testConfig()))->products();

    $found = $products->search('Test');
    $page = $products->paginate();
    $products->paginate(['start' => 10, 'length' => 5, 'search' => 'lona', 'orderAsc' => false]);

    expect($found)->toBe(fixture('product-search')['body'])
        ->and($page)->toBe(fixture('product-paginate')['body'])
        ->and($page)->toHaveKeys(['recordsTotal', 'recordsFiltered', 'data'])
        ->and($transport->sent()[0])->toBe('GET /Product?keyword=Test')
        ->and($transport->requests[1]->url)->toEndWith('/products')
        ->and($transport->requests[1]->query)->toMatchArray(['start' => 0, 'length' => 100, 'orderAsc' => 'true'])
        ->and($transport->requests[2]->query)->toMatchArray(['start' => 10, 'length' => 5, 'search' => 'lona', 'orderAsc' => 'false']);
});

it('reports an unknown product and an incomplete one', function () {
    $transport = new FakeTransport([
        FakeTransport::fixture('product-find-unknown'),
        FakeTransport::fixture('product-create-invalid'),
    ]);
    $products = (new Facturama($transport, testConfig()))->products();

    $unknown = thrownBy(fn () => $products->find('nope'));
    $invalid = thrownBy(fn () => $products->create(['Name' => 'x']));

    expect($unknown)->toBeInstanceOf(ValidationException::class)
        ->and($invalid)->toBeInstanceOf(ValidationException::class)
        ->and($invalid)->not->toBeInstanceOf(ServerException::class)
        ->and($transport->requests)->toHaveCount(2);
});
