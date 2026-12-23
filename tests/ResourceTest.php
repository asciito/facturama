<?php

use Asciito\Facturama\Attributes\Endpoint;
use Asciito\Facturama\Client;
use Asciito\Facturama\Exceptions\ServerException;
use Asciito\Facturama\Resource;
use Asciito\Facturama\Tests\FakeTransport;
use Asciito\Facturama\Transport\Response;
use Asciito\Facturama\Transport\TransportException;

use function Asciito\Facturama\Tests\testConfig;
use function Asciito\Facturama\Tests\thrownBy;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';

/**
 * A resource of made-up endpoints that hands its arguments straight to send().
 */
final class EndpointProbe extends Resource
{
    /**
     * @param  array<string, mixed>  $options
     */
    #[Endpoint('POST', '/notes/{id}', query: ['draft', 'notify'])]
    public function create(string $id, array $options): Response
    {
        return $this->send(__FUNCTION__, ['id' => $id], $options);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    #[Endpoint('GET', '/notes', query: ['keyword', 'page'])]
    public function search(array $options): Response
    {
        return $this->send(__FUNCTION__, [], $options);
    }

    /**
     * @param  array<string, string>  $path
     */
    #[Endpoint('GET', '/notes/{id}', retry: false)]
    public function find(array $path): Response
    {
        return $this->send(__FUNCTION__, $path);
    }

    public function unmarked(): Response
    {
        return $this->send(__FUNCTION__);
    }
}

it('sends what the endpoint attribute declares', function () {
    $transport = new FakeTransport([FakeTransport::answer(), FakeTransport::answer()]);
    $probe = new EndpointProbe(new Client($transport, testConfig()));

    $probe->create('a b/c', ['draft' => '1', 'notify' => null, 'Title' => 'Lona']);
    $probe->search(['keyword' => 'lona', 'page' => null]);

    [$post, $get] = $transport->requests;

    expect($post->method)->toBe('POST')
        ->and($post->url)->toBe('https://apisandbox.facturama.mx/notes/a%20b%2Fc')
        ->and($post->query)->toBe(['draft' => '1'])
        ->and($post->json)->toBe(['Title' => 'Lona'])
        ->and($get->method)->toBe('GET')
        ->and($get->url)->toBe('https://apisandbox.facturama.mx/notes')
        ->and($get->query)->toBe(['keyword' => 'lona'])
        ->and($get->json)->toBeNull();
});

it('refuses a call that does not match its endpoint', function (Closure $call) {
    $transport = new FakeTransport([]);
    $probe = new EndpointProbe(new Client($transport, testConfig()));

    expect(thrownBy(fn () => $call($probe)))->toBeInstanceOf(LogicException::class)
        ->and($transport->requests)->toBe([]);
})->with([
    'a method without an endpoint' => [fn (EndpointProbe $probe) => $probe->unmarked()],
    'a missing path parameter' => [fn (EndpointProbe $probe) => $probe->find([])],
    'an unknown path parameter' => [fn (EndpointProbe $probe) => $probe->find(['id' => '1', 'rfc' => 'EKU9003173C9'])],
    'a body key in a GET' => [fn (EndpointProbe $probe) => $probe->search(['Title' => 'Lona'])],
]);

it('does not retry an endpoint marked as not retryable', function (Response|TransportException $failure) {
    $transport = new FakeTransport([$failure, FakeTransport::answer(['Id' => '1'])]);
    $probe = new EndpointProbe(new Client($transport, testConfig(retries: 2)));

    expect(thrownBy(fn () => $probe->find(['id' => '1'])))->toBeInstanceOf(ServerException::class)
        ->and($transport->requests)->toHaveCount(1);
})->with([
    'a 503' => [fn () => FakeTransport::answer('Service Unavailable', 503)],
    'a lost connection' => [fn () => new TransportException('Connection timed out.')],
]);
