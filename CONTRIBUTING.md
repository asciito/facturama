# Contributing

Thank you for helping. Bugs and ideas go in an [issue](https://github.com/asciito/facturama/issues); a vulnerability never does, see [SECURITY.md](SECURITY.md).

## Setup

You need PHP 8.4 or later and Composer.

```shell
composer install
composer spec    # download the Facturama spec the tests read
composer check   # style (Pint), static analysis (PHPStan) and tests (Pest)
```

`composer format` fixes the style. The tests never call Facturama, so you need no account.

`composer spec` runs `php bin/spec fetch`: it downloads the API description [Facturama publishes](https://facturama.mintlify.site/api-reference/openapi.json) into `spec/openapi.json` and rejects it unless its sha256 is the one in `spec/VERSION`. The file belongs to Facturama and we do not redistribute it, so git ignores it: never commit it. Without it, the tests that read it are skipped.

## Pull requests

- Branch from `main` and keep the pull request small: one change, with its test.
- Write the commits as [Conventional Commits](https://www.conventionalcommits.org), such as `fix: read the message of a 409`.
- Add a line to `Unreleased` in `CHANGELOG.md` when a user would notice the change.
- `composer check` must pass. The same checks run on every pull request.

## How it is built

`Facturama` gives one resource per group of calls (`src/Resources/`). Each public method of a resource declares its operation with an `#[Endpoint]` and sends it with `send()`; `Client` adds the credential, retries and maps the errors; a `Transport` sends the request.

```php
#[Endpoint('DELETE', '/Product/{id}', 'Product_Delete', retry: false)]
public function delete(string $id): array
{
    return (array) $this->send(__FUNCTION__, ['id' => $id])->json();
}
```

`Endpoint` takes the verb, the path, the `operationId` of `spec/openapi.json`, the keys that go in the query and whether a server error is retried. Use `retry: false` when sending the call twice would repeat its effect. Mark every parameter that carries a password or a key with `#[\SensitiveParameter]`; no answer may return one.

## Adding an operation

1. Accept the spec published now with `php bin/spec fetch --update`, which also rewrites `spec/VERSION`, then `php bin/spec fixtures` to update `tests/Schemas/`.
2. Name the operation in `spec/names.php` and run `php bin/spec scaffold`. It adds a method that throws `NotImplementedException`.
3. Write its test and add its call to `tests/Contract/calls.php`. The contract test checks the request against the spec.
4. Replace the `throw` with the call and tighten its types.

If you cannot record an answer in the sandbox, say why in `NOT_VALIDATED`, in `bin/spec`.

## Fixtures

`tests/Fixtures/` holds answers of the Facturama sandbox as `{"status": <code>, "body": <body>}`. List a new one in `tests/Schemas/recorded.php`. If the sandbox really answers unlike the spec, explain it in `tests/Schemas/differences.php`.

This repository is public. Use only the test RFCs of the SAT and `example.com` addresses, and replace anything that identifies you or your account. `tests/FixturesTest.php` catches the usual slips, not all of them.
