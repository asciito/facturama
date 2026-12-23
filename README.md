# Facturama for PHP

[![Tests](https://github.com/asciito/facturama/actions/workflows/tests.yml/badge.svg)](https://github.com/asciito/facturama/actions/workflows/tests.yml)

A typed client for the [Facturama](https://facturama.mx) Multiemisor API (CFDI 4.0). It sends and returns data objects, turns errors into exceptions and retries only what is safe to retry. It works with the HTTP client you choose: Laravel, Guzzle, any other PSR-18 client, or your own.

This is an independent package, not an official Facturama product.

## Installation

It needs PHP 8.4 or later. Install it from this repository:

```json
{
    "repositories": [{ "type": "vcs", "url": "https://github.com/asciito/facturama" }],
    "require": {
        "asciito/facturama": "^1.0"
    }
}
```

There is no service provider nor config file: build the client yourself, with a transport and a `Config`.

```php
use Asciito\Facturama\Config;
use Asciito\Facturama\Facturama;

$facturama = new Facturama($transport, new Config(
    user: $user,
    password: $password,
    sandbox: true, // https://apisandbox.facturama.mx; false for https://api.facturama.mx
));
```

`Config` also takes `timeout` (30 s), `connectTimeout` (10 s), `retries` (2) and `retryDelayMs` (500).

## Choosing a transport

A transport only sends a request and hands back the answer. The credential, the retries and the exceptions are the same over any of them.

### Laravel

Needs `illuminate/http`, which every Laravel application has. Your tests can use `Http::fake()` as always.

```php
use Asciito\Facturama\Transport\LaravelTransport;
use Illuminate\Http\Client\Factory;

$transport = new LaravelTransport(app(Factory::class));
```

### Guzzle or any PSR-18 client

Needs `psr/http-client` and `psr/http-factory`, which Guzzle brings.

```php
use Asciito\Facturama\Transport\Psr18Transport;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;

$factory = new HttpFactory;
$transport = new Psr18Transport(new Client(['timeout' => 30, 'connect_timeout' => 10]), $factory, $factory);
```

PSR-18 defines no time limits, so the `timeout` and `connectTimeout` of `Config` are not applied here: set them on your client.

### Your own

Implement `Asciito\Facturama\Transport\Transport`. Return the answer with any status, never throw for a 4xx or a 5xx, and throw `TransportException`, with only a message, when there was no answer.

```php
use Asciito\Facturama\Transport\Request;
use Asciito\Facturama\Transport\Response;
use Asciito\Facturama\Transport\Transport;

final class MyTransport implements Transport
{
    public function send(#[\SensitiveParameter] Request $request): Response
    {
        // Send $request->method, url, query, headers and json with your client.

        return new Response($status, $headers, $body);
    }
}
```

The request carries the credential and may carry a CSD: never log nor keep it.

## Stamping a CFDI

```php
use Asciito\Facturama\Data\CfdiRequest;
use Asciito\Facturama\Data\Issuer;
use Asciito\Facturama\Data\Item;
use Asciito\Facturama\Data\Receiver;
use Asciito\Facturama\Data\Tax;

$stamped = $facturama->cfdis()->create(new CfdiRequest(
    cfdiType: 'I',
    nameId: '1',
    folio: '000123',
    date: '2026-11-26T12:00:00',
    expeditionPlace: '64000',
    issuer: new Issuer(rfc: 'EKU9003173C9', name: 'ESCUELA KEMPER URGATE', fiscalRegime: '601'),
    receiver: new Receiver(rfc: 'URE180429TM6', name: 'UNIVERSIDAD ROBOTICA ESPAÑOLA', fiscalRegime: '601', taxZipCode: '86991', cfdiUse: 'G03'),
    items: [new Item(
        productCode: '82121503',
        unitCode: 'H87',
        description: 'Impresión de lona 2 x 1 m',
        quantity: 100,
        unitPrice: 10.0,
        subtotal: 1000.0,
        taxObject: '02',
        total: 1160.0,
        taxes: [new Tax(name: 'IVA', base: 1000.0, rate: 0.16, total: 160.0)],
    )],
    serie: 'F',
    paymentForm: '03',
    paymentMethod: 'PUE',
));

$stamped->uuid;           // the UUID of the stamp
$stamped->xml;            // the stamped XML, decoded
$stamped->alreadyStamped; // true when Facturama answered 208
```

Facturama has no idempotency key: it recognizes a repeated CFDI by its folio and date and answers 208 with the CFDI it already stamped. Fix both once and send them the same on every retry. Before retrying a request that timed out, look the folio up with `cfdis()->findByFolio($issuerRfc, $folio, $serie)`.

Payment complements, global invoices and credit notes take `paymentComplement`, `globalInformation` and `relations`. A payment CFDI sends no items, payment form, payment method nor currency.

`cfdis()->cancel($id, $motive, $replacementUuid)` checks the motive before calling, because Facturama does not: it must be `01` to `04`, and the replacement UUID goes with `01` only. Anything else throws `InvalidArgumentException`.

## Everything else

| Resource          | What it does                                                                    |
| ----------------- | ------------------------------------------------------------------------------- |
| `cfdis()`         | Stamps, finds, downloads, emails and cancels CFDI, and asks for their SAT status |
| `csds()`          | Registers, updates and deletes the CSD of an issuer                             |
| `customers()`     | The customers, the validation of a receiver and the reading of a tax certificate |
| `products()`      | The products                                                                    |
| `retentions()`    | The CFDI of retentions                                                          |
| `catalogs()`      | The SAT catalogs                                                                |
| `account()`       | The plan, the folio balance and the tax profile of the account                  |
| `branchOffices()` | The branch offices and their series                                             |
| `webCfdis()`      | The CFDI of the API Web, issued with the tax profile of the account             |

`csds()->all()` and `csds()->find()` throw `NotImplementedException` on purpose: Facturama answers them with the private key and the password of the CSD, and no answer of this package carries a secret.

## Errors

Every error of a call extends `Asciito\Facturama\Exceptions\FacturamaException`, which carries the HTTP `status` and the raw `body` of the answer, never the request nor the credential. The message is safe to log: it never holds a whole answer nor the URL of the request, which can carry an RFC. `body` is not: read it, never log it.

| Answer                                                    | Exception                 | Retried              |
| --------------------------------------------------------- | ------------------------- | -------------------- |
| 401, 403                                                  | `AuthenticationException` | No                   |
| Any other 4xx                                             | `ValidationException`     | No                   |
| A 500 whose `ExceptionType` ends in `ValidationException` | `ValidationException`     | No                   |
| Any other 5xx, a timeout or a lost connection             | `ServerException`         | Yes, `retries` times |

`ValidationException::$errors` holds the messages by field. A call that would repeat its effect, such as creating a customer or sending an email, is sent once whatever the error: its `#[Endpoint]` says `retry: false`.

## Releases

Versions follow [Semantic Versioning](https://semver.org). To release one:

1. Move the changes of `CHANGELOG.md` from `Unreleased` to the new version, in a pull request to `main`.
2. Tag that commit of `main`: `git tag vX.Y.Z && git push origin vX.Y.Z`.

The tag runs every check again and, if they pass, publishes the GitHub release with its notes.

## Contributing and security

See [CONTRIBUTING.md](CONTRIBUTING.md). Report a vulnerability in private, as [SECURITY.md](SECURITY.md) says.

## License

[MIT](LICENSE). The tests check the package against the API description [Facturama publishes](https://facturama.mintlify.site/api-reference/openapi.json). It belongs to Facturama and is not distributed here: `composer spec` downloads it. The schemas of `tests/Schemas/` are taken from it and are not covered by this license.
