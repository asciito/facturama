<?php

use Asciito\Facturama\Tests\SchemaValidator;

require_once __DIR__.'/SchemaValidator.php';

/*
| The minimal validator that checks a recorded answer against the schema
| bin/spec fixtures writes for it. It checks the shape of what Facturama
| answers and ignores what only describes what is sent.
*/

function invoiceSchema(): array
{
    return [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['Id', 'Status'],
        'properties' => [
            'Id' => ['type' => 'string', 'minLength' => 1, 'description' => 'The id'],
            'Status' => ['type' => 'string', 'enum' => ['active', 'canceled']],
            'Total' => ['type' => 'number', 'format' => 'decimal', 'minimum' => 0],
            'Folio' => ['type' => 'integer', 'nullable' => true],
            'Paid' => ['type' => 'boolean'],
            'Items' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'Taxes' => ['type' => 'array', 'items' => ['type' => 'string', 'pattern' => '^\d+$']],
                    ],
                ],
            ],
            'Receiver' => ['nullable' => true, 'oneOf' => [['type' => 'string'], ['type' => 'object']]],
            'Issuer' => ['allOf' => [
                ['type' => 'object', 'properties' => ['Rfc' => ['type' => 'string']]],
                ['type' => 'object', 'additionalProperties' => false, 'properties' => ['Name' => ['type' => 'string']]],
            ]],
            'Related' => ['x-recursive' => 'Invoice'],
        ],
        'x-abstract' => false,
        'title' => 'Invoice',
    ];
}

it('accepts what the schema describes', function () {
    $invoice = [
        'Id' => 'abc',
        'Status' => 'active',
        'Total' => 116,
        'Folio' => null,
        'Paid' => false,
        'Items' => [['Taxes' => ['002']], new stdClass],
        'Receiver' => 'XAXX010101000',
        'Issuer' => ['Rfc' => 'EKU9003173C9', 'Name' => 'ESCUELA KEMPER URGATE'],
        'Related' => ['anything' => [1, 'two']],
    ];

    expect(SchemaValidator::errors($invoice, invoiceSchema()))->toBe([])
        ->and(SchemaValidator::errors(['Id' => 'abc', 'Status' => 'canceled', 'Total' => 1.5, 'Receiver' => null], invoiceSchema()))->toBe([])
        ->and(SchemaValidator::errors(json_decode('{"Id": "abc", "Status": "active", "Items": [{}]}'), invoiceSchema()))->toBe([])
        ->and(SchemaValidator::errors([], ['type' => 'array']))->toBe([]);
});

it('reports where a value breaks its schema', function () {
    $invoice = [
        'Status' => 'paid',
        'Total' => '116',
        'Folio' => 1.5,
        'Paid' => 'no',
        'Items' => [['Taxes' => null], ['Taxes' => [2]]],
        'Receiver' => 5,
        'Issuer' => ['Rfc' => 'EKU9003173C9', 'Name' => 'ESCUELA KEMPER URGATE', 'Regime' => '601'],
        'Extra' => true,
    ];

    expect(SchemaValidator::errors($invoice, invoiceSchema()))->toBe([
        '$.Id: is required',
        '$.Status: "paid" is not one of "active", "canceled"',
        '$.Total: expected number, got string',
        '$.Folio: expected integer, got number',
        '$.Paid: expected boolean, got string',
        '$.Items[0].Taxes: expected array, got null',
        '$.Items[1].Taxes[0]: expected string, got integer',
        '$.Receiver: expected string, got integer',
        '$.Issuer.Regime: is not in the schema',
        '$.Extra: is not in the schema',
    ])->and(SchemaValidator::errors(['a' => 1], ['type' => 'array'], '$.Data'))->toBe(['$.Data: expected array, got object'])
        ->and(SchemaValidator::errors(json_decode('[]'), ['type' => 'object']))->toBe(['$: expected object, got array'])
        ->and(SchemaValidator::errors(json_decode('{"Extra": 1}'), ['type' => 'object', 'additionalProperties' => false]))->toBe(['$.Extra: is not in the schema']);
});

it('refuses a keyword it does not know', function () {
    SchemaValidator::errors('abc', ['type' => 'string', 'const' => 'abc']);
})->throws(InvalidArgumentException::class, 'Unknown schema keyword "const" at $.');
