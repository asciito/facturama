<?php

use Asciito\Facturama\Data\SubscriptionPlan;
use Asciito\Facturama\Facturama;
use Asciito\Facturama\Resources\Account;
use Asciito\Facturama\Tests\FakeTransport;

use function Asciito\Facturama\Tests\fixture;
use function Asciito\Facturama\Tests\testConfig;

require_once __DIR__.'/Helpers.php';
require_once __DIR__.'/FakeTransport.php';

it('reads the folio balance of the account', function () {
    $transport = new FakeTransport([FakeTransport::fixture('subscription-plan')]);

    $plan = (new Facturama($transport, testConfig()))->account()->subscriptionPlan();

    expect($plan)->toEqual(new SubscriptionPlan(plan: 'API', currentFolios: 1000, expirationDate: '2027-01-01T00:00:00'))
        ->and($plan->currentFolios)->toBe(1000)
        ->and($transport->sent())->toBe(['GET /SuscriptionPlan']);
});

/**
 * The names of the parameters of an Account method marked #[\SensitiveParameter].
 *
 * @return list<string>
 */
function sensitiveParameters(string $method): array
{
    $parameters = array_filter(
        (new ReflectionMethod(Account::class, $method))->getParameters(),
        fn (ReflectionParameter $parameter) => $parameter->getAttributes(SensitiveParameter::class) !== [],
    );

    return array_values(array_map(fn (ReflectionParameter $parameter) => $parameter->getName(), $parameters));
}

it('never returns the csd nor the fiel of the tax entity', function () {
    $profile = [
        'FiscalRegime' => '601',
        'ComercialName' => 'Lonas del Norte',
        'Rfc' => 'EKU9003173C9',
        'TaxName' => 'ESCUELA KEMPER URGATE',
        'Email' => 'lonas@example.com',
        'Phone' => '8180000000',
        'TaxAddress' => ['Street' => 'Av. Uno', 'ZipCode' => '64000'],
        'IssuedIn' => ['ZipCode' => '64000'],
        'UrlLogo' => 'https://example.com/logo.png',
    ];
    $transport = new FakeTransport([FakeTransport::answer($profile + [
        'Csd' => ['Certificate' => 'invented-certificate', 'PrivateKeyPassword' => 'invented-csd-password'],
        'Fiel' => ['PrivateKeyPassword' => 'invented-fiel-password'],
    ])]);

    $taxEntity = (new Facturama($transport, testConfig()))->account()->taxEntity();

    expect($taxEntity)->toBe($profile)
        ->not->toHaveKeys(['Csd'])
        ->not->toHaveKeys(['Fiel'])
        ->and(json_encode($taxEntity))
        ->not->toContain('invented-certificate')
        ->not->toContain('invented-csd-password')
        ->not->toContain('invented-fiel-password')
        ->and($transport->sent())->toBe(['GET /TaxEntity']);
});

it('uploads the csd, the fiel and the logo', function () {
    $transport = new FakeTransport(array_fill(0, 4, FakeTransport::answer('', 204)));
    $account = (new Facturama($transport, testConfig()))->account();
    $secrets = ['Certificate' => 'Y2VydGlmaWNhdGU=', 'PrivateKey' => 'cHJpdmF0ZS1rZXk=', 'PrivateKeyPassword' => '12345678a'];

    $account->uploadCsd($secrets['Certificate'], $secrets['PrivateKey'], $secrets['PrivateKeyPassword']);
    $account->uploadFiel($secrets['Certificate'], $secrets['PrivateKey'], $secrets['PrivateKeyPassword']);
    $account->uploadLogo('aW1hZ2U=', 'png');
    $account->uploadLogo('https://example.com/logo.png');

    expect($transport->sent())->toBe([
        'PUT /TaxEntity/UploadCsd',
        'PUT /TaxEntity/UploadFiel',
        'PUT /TaxEntity/UploadLogo',
        'PUT /TaxEntity/UploadLogo',
    ])
        ->and($transport->requests[0]->json)->toBe($secrets)
        ->and($transport->requests[1]->json)->toBe($secrets)
        ->and($transport->requests[2]->json)->toBe(['Image' => 'aW1hZ2U=', 'Type' => 'png'])
        ->and($transport->requests[3]->json)->toBe(['Image' => 'https://example.com/logo.png'])
        ->and(sensitiveParameters('uploadCsd'))->toBe(['privateKey', 'privateKeyPassword'])
        ->and(sensitiveParameters('uploadFiel'))->toBe(['privateKey', 'privateKeyPassword'])
        ->and(sensitiveParameters('uploadLogo'))->toBe([]);
});

it('updates the tax entity and reads the billing data', function () {
    $transport = new FakeTransport([FakeTransport::answer('', 204), FakeTransport::fixture('tax-entity-billing-data')]);
    $account = (new Facturama($transport, testConfig()))->account();
    $taxEntity = [
        'FiscalRegime' => '601',
        'Rfc' => 'EKU9003173C9',
        'TaxName' => 'ESCUELA KEMPER URGATE',
        'Email' => 'lonas@example.com',
        'TaxAddress' => ['Street' => 'Av. Uno', 'ZipCode' => '64000'],
        'PasswordSat' => 'invented-sat-password',
    ];

    $account->updateTaxEntity($taxEntity);
    $billingData = $account->billingData();

    expect($billingData)->toBe(fixture('tax-entity-billing-data')['body'])
        ->and(sensitiveParameters('updateTaxEntity'))->toBe(['taxEntity'])
        ->and($transport->sent())->toBe(['PUT /TaxEntity', 'GET /taxEntity/billing-data'])
        ->and($transport->requests[0]->json)->toBe($taxEntity);
});

it('reads the tax entity the sandbox answers without its csd nor its fiel', function () {
    $transport = new FakeTransport([FakeTransport::fixture('tax-entity')]);
    $recorded = fixture('tax-entity')['body'];

    $taxEntity = (new Facturama($transport, testConfig()))->account()->taxEntity();

    expect($taxEntity)->toBe(array_diff_key($recorded, ['Csd' => 1, 'Fiel' => 1]))
        ->toHaveKeys(['Rfc', 'TaxAddress', 'IssuedIn']);
});
