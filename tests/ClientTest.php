<?php

use Asciito\Facturama\Client;
use Asciito\Facturama\Exceptions\AuthenticationException;
use Asciito\Facturama\Exceptions\ServerException;
use Asciito\Facturama\Exceptions\ValidationException;
use Asciito\Facturama\Tests\FakeTransport;
use Asciito\Facturama\Transport\TransportException;

use function Asciito\Facturama\Tests\testConfig;
use function Asciito\Facturama\Tests\thrownBy;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';

it('authenticates with basic credentials against the sandbox host', function () {
    $transport = new FakeTransport(array_fill(0, 2, FakeTransport::answer(['Plan' => 'Multiemisor'])));

    (new Client($transport, testConfig()))->get('/SuscriptionPlan');
    (new Client($transport, testConfig(sandbox: false)))->get('/SuscriptionPlan');

    [$sandbox, $production] = $transport->requests;

    expect($sandbox->url)->toBe('https://apisandbox.facturama.mx/SuscriptionPlan')
        ->and($sandbox->headers['Authorization'])->toBe('Basic '.base64_encode('api-user:api-secret'))
        ->and($sandbox->headers['Accept'])->toBe('application/json')
        ->and($production->url)->toBe('https://api.facturama.mx/SuscriptionPlan');
});

it('turns a validation error into an exception with field messages', function () {
    $transport = new FakeTransport([FakeTransport::fixture('csd-register-wrong-password')]);

    $exception = thrownBy(fn () => (new Client($transport, testConfig()))->post('/api-lite/csds', []));

    expect($exception)->toBeInstanceOf(ValidationException::class)
        ->and($exception->getMessage())->toBe('La solicitud no es válida.')
        ->and($exception->status)->toBe(400)
        ->and($exception->errors['Certificate'])->toBe(["El certificado (.cer) no corresponde a su RFC. Pertenece al RFC 'EKU9003173C9'"]);
});

it('reads the message of a validation error without fields', function () {
    $transport = new FakeTransport([FakeTransport::fixture('cfdi-create-invalid')]);

    $exception = thrownBy(fn () => (new Client($transport, testConfig()))->post('/api-lite/4/cfdis', []));

    expect($exception)->toBeInstanceOf(ValidationException::class)
        ->and($exception->getMessage())->toStartWith('El campo Nombre del receptor')
        ->and($exception->errors)->toBe([]);
});

it('keeps an answer without a message out of the error', function (string $body, string $message) {
    $transport = new FakeTransport([FakeTransport::answer($body, 400)]);

    $exception = thrownBy(fn () => (new Client($transport, testConfig()))->post('/api-lite/4/cfdis', []));

    expect($exception)->toBeInstanceOf(ValidationException::class)
        ->and($exception->getMessage())->toBe($message)
        ->and($exception->body)->toBe($body);
})->with([
    'a page' => ['<html>Rfc=EKU9003173C9</html>', 'Facturama refused the request with a 400.'],
    'an object without a message' => ['{"Rfc":"EKU9003173C9"}', 'Facturama refused the request with a 400.'],
    'a message alone' => ['"CFDI40145: El nombre no corresponde."', 'CFDI40145: El nombre no corresponde.'],
]);

it('treats the validation 500 as a validation error', function () {
    $transport = new FakeTransport([FakeTransport::fixture('cfdi-create-missing-fields')]);

    $exception = thrownBy(fn () => (new Client($transport, testConfig()))->post('/api-lite/4/cfdis', []));

    expect($exception)->toBeInstanceOf(ValidationException::class)
        ->and($exception->getMessage())->toBe('RequiredIfAttribute: validation applied to GlobalInformation field failed.')
        ->and($exception->status)->toBe(500)
        ->and($transport->requests)->toHaveCount(1);
});

it('fails authentication without retrying', function () {
    $transport = new FakeTransport([FakeTransport::fixture('unauthorized')]);

    $exception = thrownBy(fn () => (new Client($transport, testConfig()))->get('/SuscriptionPlan'));

    expect($exception)->toBeInstanceOf(AuthenticationException::class)
        ->and($exception->status)->toBe(401)
        ->and($exception->getMessage())->not->toContain('api-secret')
        ->and((string) $exception->body)->not->toContain('api-secret')
        ->and($transport->requests)->toHaveCount(1);
});

it('retries on server errors but not on client errors', function () {
    $unavailable = FakeTransport::answer('', 503);
    $recovers = new FakeTransport([$unavailable, $unavailable, FakeTransport::answer(['Plan' => 'Multiemisor'])]);
    $alwaysDown = new FakeTransport(array_fill(0, 3, $unavailable));
    $rejected = new FakeTransport([FakeTransport::answer(['Message' => 'La solicitud no es válida.'], 400)]);

    $response = (new Client($recovers, testConfig(retries: 2)))->get('/SuscriptionPlan');
    $down = thrownBy(fn () => (new Client($alwaysDown, testConfig(retries: 2)))->get('/SuscriptionPlan'));
    $invalid = thrownBy(fn () => (new Client($rejected, testConfig(retries: 2)))->post('/api-lite/4/cfdis', []));

    expect($response->json('Plan'))->toBe('Multiemisor')
        ->and($down)->toBeInstanceOf(ServerException::class)
        ->and($down->status)->toBe(503)
        ->and($invalid)->toBeInstanceOf(ValidationException::class)
        ->and($recovers->requests)->toHaveCount(3)
        ->and($alwaysDown->requests)->toHaveCount(3)
        ->and($rejected->requests)->toHaveCount(1);
});

it('retries a lost connection', function () {
    $lostConnection = new TransportException('Connection timed out.');
    $recovers = new FakeTransport([$lostConnection, FakeTransport::answer(['Plan' => 'Multiemisor'])]);
    $unreachable = new FakeTransport(array_fill(0, 3, $lostConnection));

    $response = (new Client($recovers, testConfig()))->get('/SuscriptionPlan');
    $lost = thrownBy(fn () => (new Client($unreachable, testConfig()))->get('/SuscriptionPlan'));

    expect($response->json('Plan'))->toBe('Multiemisor')
        ->and($lost)->toBeInstanceOf(ServerException::class)
        ->and($lost->status)->toBeNull()
        ->and($lost->getPrevious())->toBeNull();
});
