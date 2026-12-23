<?php

use Asciito\Facturama\Client;
use Asciito\Facturama\Config;
use Asciito\Facturama\Data\SubscriptionPlan;
use Asciito\Facturama\Exceptions\AuthenticationException;
use Asciito\Facturama\Exceptions\ServerException;
use Asciito\Facturama\Exceptions\ValidationException;
use Asciito\Facturama\Facturama;
use Asciito\Facturama\Tests\FakeTransport;
use Asciito\Facturama\Transport\LaravelTransport;
use Asciito\Facturama\Transport\Psr18Transport;
use Asciito\Facturama\Transport\Request;
use Asciito\Facturama\Transport\TransportException;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request as LaravelRequest;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

use function Asciito\Facturama\Tests\testConfig;
use function Asciito\Facturama\Tests\thrownBy;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';

it('sends the credential, the host and the json body through the transport', function () {
    $transport = new FakeTransport([FakeTransport::answer(['Id' => '1'], 201), FakeTransport::answer([])]);
    $client = new Client($transport, new Config(user: 'api-user', password: 'api-secret', timeout: 20, connectTimeout: 5));

    $client->post('/api-lite/4/cfdis', ['Folio' => '1']);
    $client->get('/cfdi', ['type' => 'issuedLite']);

    [$post, $get] = $transport->requests;
    expect($post)->toEqual(new Request(
        method: 'POST',
        url: 'https://apisandbox.facturama.mx/api-lite/4/cfdis',
        headers: [
            'Authorization' => 'Basic '.base64_encode('api-user:api-secret'),
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ],
        json: ['Folio' => '1'],
        timeout: 20,
        connectTimeout: 5,
    ))
        ->and($get->method)->toBe('GET')
        ->and($get->url)->toBe('https://apisandbox.facturama.mx/cfdi')
        ->and($get->query)->toBe(['type' => 'issuedLite'])
        ->and($get->json)->toBeNull()
        ->and($get->headers['Content-Type'])->toBe('application/json');
});

it('keeps the address of a lost request out of the error', function () {
    $transport = new FakeTransport([new TransportException('cURL error 28: Operation timed out (see https://curl.haxx.se/libcurl/c/libcurl-errors.html) for https://apisandbox.facturama.mx/api-lite/cfdis?rfcIssuer=EKU9003173C9')]);

    $lost = thrownBy(fn () => (new Client($transport, testConfig(retries: 0)))->get('/api-lite/cfdis', ['rfcIssuer' => 'EKU9003173C9']));

    expect($lost)->toBeInstanceOf(ServerException::class)
        ->and($lost->getMessage())->toBe('Facturama could not be reached: cURL error 28: Operation timed out');
});

it('retries a server error and a lost connection through the transport', function () {
    $afterError = new FakeTransport([FakeTransport::answer('', 503), FakeTransport::answer(['Plan' => 'API'])]);
    $afterLoss = new FakeTransport([new TransportException('Connection timed out.'), FakeTransport::answer(['Plan' => 'API'])]);
    $down = new FakeTransport(array_fill(0, 3, FakeTransport::answer('Service Unavailable', 503)));
    $unreachable = new FakeTransport(array_fill(0, 3, new TransportException('Connection timed out.')));

    $recovered = (new Client($afterError, testConfig(retries: 2)))->get('/SuscriptionPlan');
    $reconnected = (new Client($afterLoss, testConfig(retries: 2)))->get('/SuscriptionPlan');
    $failed = thrownBy(fn () => (new Client($down, testConfig(retries: 2)))->get('/SuscriptionPlan'));
    $lost = thrownBy(fn () => (new Client($unreachable, testConfig(retries: 2)))->get('/SuscriptionPlan'));

    expect($recovered->json('Plan'))->toBe('API')
        ->and($reconnected->json('Plan'))->toBe('API')
        ->and($failed)->toBeInstanceOf(ServerException::class)
        ->and($failed->status)->toBe(503)
        ->and($failed->body)->toBe('Service Unavailable')
        ->and($failed->getPrevious())->toBeNull()
        ->and($lost)->toBeInstanceOf(ServerException::class)
        ->and($lost->getMessage())->toBe('Facturama could not be reached: Connection timed out.')
        ->and($lost->status)->toBeNull()
        ->and($lost->body)->toBeNull()
        ->and($lost->getPrevious())->toBeNull()
        ->and($down->requests)->toHaveCount(3)
        ->and($unreachable->requests)->toHaveCount(3);
});

it('maps the errors the same for any transport', function () {
    $cases = [
        [FakeTransport::fixture('unauthorized'), AuthenticationException::class],
        [FakeTransport::answer('', 403), AuthenticationException::class],
        [FakeTransport::fixture('csd-register-wrong-password'), ValidationException::class],
        [FakeTransport::fixture('cfdi-create-missing-fields'), ValidationException::class],
    ];

    foreach ($cases as [$answer, $exception]) {
        $transport = new FakeTransport([$answer]);

        $thrown = thrownBy(fn () => (new Client($transport, testConfig(retries: 2)))->post('/api-lite/4/cfdis', []));

        expect($thrown)->toBeInstanceOf($exception)
            ->and($thrown->status)->toBe($answer->status())
            ->and($transport->requests)->toHaveCount(1);
    }
});

it('runs a call of a resource over the given transport', function () {
    $transport = new FakeTransport([FakeTransport::fixture('subscription-plan')]);

    $plan = (new Facturama($transport, testConfig()))->account()->subscriptionPlan();

    expect($plan)->toEqual(new SubscriptionPlan(plan: 'API', currentFolios: 1000, expirationDate: '2027-01-01T00:00:00'))
        ->and($transport->requests[0]->url)->toBe('https://apisandbox.facturama.mx/SuscriptionPlan');
});

it('sends a request with a psr-18 client', function () {
    $factory = new HttpFactory;
    $psrClient = new class($factory) implements ClientInterface
    {
        public ?RequestInterface $sent = null;

        public bool $offline = false;

        public function __construct(private HttpFactory $factory) {}

        public function sendRequest(RequestInterface $request): ResponseInterface
        {
            if ($this->offline) {
                throw new class($request) extends RuntimeException implements NetworkExceptionInterface
                {
                    public function __construct(private RequestInterface $request)
                    {
                        parent::__construct('Could not resolve host.');
                    }

                    public function getRequest(): RequestInterface
                    {
                        return $this->request;
                    }
                };
            }

            $this->sent = $request;

            return $this->factory->createResponse(201)
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->factory->createStream('{"Id":"1"}'));
        }
    };
    $transport = new Psr18Transport($psrClient, $factory, $factory);

    $response = $transport->send(new Request(
        method: 'POST',
        url: 'https://apisandbox.facturama.mx/api-lite/4/cfdis',
        headers: ['Authorization' => 'Basic abc', 'Content-Type' => 'application/json'],
        query: ['rfc issuer' => 'EKU9003173C9', 'paid' => true],
        json: ['Folio' => '1'],
    ));
    $psrClient->offline = true;
    $lost = thrownBy(fn () => $transport->send(new Request(method: 'GET', url: 'https://apisandbox.facturama.mx/SuscriptionPlan')));

    expect($psrClient->sent?->getMethod())->toBe('POST')
        ->and((string) $psrClient->sent?->getUri())->toBe('https://apisandbox.facturama.mx/api-lite/4/cfdis?rfc%20issuer=EKU9003173C9&paid=1')
        ->and($psrClient->sent?->getHeaderLine('Authorization'))->toBe('Basic abc')
        ->and($psrClient->sent?->getHeaderLine('Content-Type'))->toBe('application/json')
        ->and((string) $psrClient->sent?->getBody())->toBe('{"Folio":"1"}')
        ->and($response->status())->toBe(201)
        ->and($response->header('content-type'))->toBe('application/json')
        ->and($response->json('Id'))->toBe('1')
        ->and($lost)->toBeInstanceOf(TransportException::class)
        ->and($lost->getMessage())->toBe('Could not resolve host.')
        ->and($lost->getPrevious())->toBeNull();
});

it('applies the time limits with the laravel transport', function () {
    $http = new Factory;
    $options = [];
    $http->fake(function (LaravelRequest $request, array $sent) use ($http, &$options) {
        $options = $sent;

        return $http->response(['Id' => '1'], 201);
    });
    $offline = new Factory;
    $offline->fake(['*' => $offline->failedConnection()]);

    $response = (new LaravelTransport($http))->send(new Request(
        method: 'POST',
        url: 'https://apisandbox.facturama.mx/api-lite/4/cfdis',
        headers: ['Authorization' => 'Basic abc', 'Accept' => 'application/json', 'Content-Type' => 'application/json'],
        query: ['type' => 'issuedLite'],
        json: ['Folio' => '1'],
        timeout: 7,
        connectTimeout: 3,
    ));
    $lost = thrownBy(fn () => (new LaravelTransport($offline))->send(new Request(method: 'GET', url: 'https://apisandbox.facturama.mx/SuscriptionPlan')));

    expect($options['timeout'])->toBe(7)
        ->and($options['connect_timeout'])->toBe(3)
        ->and($response->status())->toBe(201)
        ->and($response->json('Id'))->toBe('1')
        ->and($lost)->toBeInstanceOf(TransportException::class)
        ->and($lost->getPrevious())->toBeNull();
    $http->assertSent(fn (LaravelRequest $request) => $request->method() === 'POST'
        && $request->url() === 'https://apisandbox.facturama.mx/api-lite/4/cfdis?type=issuedLite'
        && $request->hasHeader('Authorization', 'Basic abc')
        && $request->hasHeader('Accept', 'application/json')
        && $request->hasHeader('Content-Type', 'application/json')
        && $request->body() === '{"Folio":"1"}');
});

it('hands back an error answer without throwing', function (Closure $transport) {
    $response = $transport()->send(new Request(method: 'GET', url: 'https://apisandbox.facturama.mx/SuscriptionPlan'));

    expect($response->status())->toBe(400)
        ->and($response->header('content-type'))->toBe('application/json')
        ->and($response->json('Message'))->toBe('Rfc no válido');
})->with([
    'the laravel transport' => [function () {
        $http = new Factory;

        return new LaravelTransport($http->fake(['*' => $http->response(['Message' => 'Rfc no válido'], 400)]));
    }],
    'guzzle as the psr-18 client' => [function () {
        $answer = new PsrResponse(400, ['Content-Type' => 'application/json'], '{"Message":"Rfc no válido"}');
        $factory = new HttpFactory;

        return new Psr18Transport(new Guzzle(['handler' => HandlerStack::create(new MockHandler([$answer]))]), $factory, $factory);
    }],
]);
