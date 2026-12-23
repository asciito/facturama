<?php

use Asciito\Facturama\Data\Csd;
use Asciito\Facturama\Exceptions\ServerException;
use Asciito\Facturama\Facturama;
use Asciito\Facturama\Tests\FakeTransport;
use Asciito\Facturama\Transport\Psr18Transport;
use Asciito\Facturama\Transport\Request;
use Asciito\Facturama\Transport\TransportException;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Request as PsrRequest;

use function Asciito\Facturama\Tests\testConfig;
use function Asciito\Facturama\Tests\thrownBy;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';

/*
| The credential and the CSD are only sent: no dump of an object of the
| package and no exception shows them, even when PHP keeps the arguments of
| each call in the trace (zend.exception_ignore_args=0).
*/

/**
 * The secrets of testConfig() and secretCsd() that a text shows.
 *
 * @return list<string>
 */
function secretsIn(string $text): array
{
    $secrets = ['api-secret', base64_encode('api-user:api-secret'), 'invented-key', 'invented-password'];

    return array_values(array_filter($secrets, fn (string $secret) => str_contains($text, $secret)));
}

function secretCsd(): Csd
{
    return new Csd(rfc: 'EKU9003173C9', certificate: 'Y2VydA==', privateKey: 'invented-key', privateKeyPassword: 'invented-password');
}

it('hides the secrets in a dump', function (Closure $object) {
    ob_start();
    var_dump($object());
    $dump = (string) ob_get_clean();

    expect($dump)->toContain('***')
        ->and(secretsIn($dump))->toBe([])
        ->and(secretsIn(print_r($object(), true)))->toBe([]);
})->with([
    'the config' => [fn () => testConfig()],
    'the client' => [fn () => new Facturama(new FakeTransport([]), testConfig())],
    'a csd' => [fn () => secretCsd()],
    'a request' => [function () {
        $transport = new FakeTransport([FakeTransport::answer()]);
        (new Facturama($transport, testConfig()))->csds()->register(secretCsd());

        return $transport->requests[0];
    }],
]);

it('keeps the secrets out of an exception and its trace', function () {
    $ignoreArguments = ini_set('zend.exception_ignore_args', '0');

    $guzzle = new Guzzle(['handler' => HandlerStack::create(new MockHandler([
        new ConnectException('Connection timed out.', new PsrRequest('GET', '/')),
    ]))]);
    $transport = new Psr18Transport($guzzle, new HttpFactory, new HttpFactory);
    $lost = thrownBy(fn () => $transport->send(new Request('POST', 'https://apisandbox.facturama.mx/api-lite/csds', [
        'Authorization' => 'Basic '.base64_encode('api-user:api-secret'),
    ], json: secretCsd()->toArray())));
    $failed = thrownBy(fn () => (new Facturama(new FakeTransport([FakeTransport::answer('', 503)]), testConfig(retries: 0)))
        ->csds()->register(secretCsd()));

    ini_set('zend.exception_ignore_args', (string) $ignoreArguments);

    foreach ([TransportException::class => $lost, ServerException::class => $failed] as $class => $exception) {
        $ownFrames = array_filter(
            $exception->getTrace(),
            fn (array $frame) => str_starts_with($frame['class'] ?? '', 'Asciito\\Facturama\\'),
        );

        expect($exception)->toBeInstanceOf($class)
            ->and($exception->getPrevious())->toBeNull()
            ->and($ownFrames)->not->toBeEmpty()
            ->and(array_filter(array_column($ownFrames, 'args')))->not->toBeEmpty()
            ->and(secretsIn(print_r($ownFrames, true)))->toBe([]);
    }
});
