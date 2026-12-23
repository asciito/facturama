<?php

use Asciito\Facturama\Tests\SchemaExample;
use Asciito\Facturama\Tests\SchemaValidator;

require_once __DIR__.'/SchemaValidator.php';
require_once __DIR__.'/SchemaExample.php';

/*
| SchemaExample builds the answer the contract tests hand the SDK for an
| operation with a response schema: it must pass that schema.
*/

it('builds an example every schema accepts', function () {
    $files = glob(__DIR__.'/Schemas/*.json') ?: [];
    $errors = [];

    foreach ($files as $file) {
        $schema = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $example = json_decode(json_encode(SchemaExample::for($schema), JSON_THROW_ON_ERROR));

        foreach (SchemaValidator::errors($example, $schema) as $error) {
            $errors[] = basename($file).' '.$error;
        }
    }

    expect($files)->toHaveCount(45)
        ->and($errors)->toBe([]);
});
