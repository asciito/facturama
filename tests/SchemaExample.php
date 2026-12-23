<?php

namespace Asciito\Facturama\Tests;

use stdClass;

/**
 * Builds a value that passes a response schema of tests/Schemas/, so a
 * contract test can hand the SDK the answer the spec documents. Every
 * property is filled: a string is "x" (or the first value of its enum), an
 * integer 1, a number 1.5, a boolean true and an array holds one item. An
 * object is a stdClass, so an empty one stays {} once encoded.
 */
final class SchemaExample
{
    /**
     * @param  array<string, mixed>  $schema
     */
    public static function for(array $schema): mixed
    {
        if (isset($schema['x-recursive'])) {
            return null;
        }

        if (isset($schema['enum'])) {
            return $schema['enum'][0];
        }

        $alternatives = $schema['oneOf'] ?? $schema['anyOf'] ?? null;

        if ($alternatives !== null) {
            return self::for($alternatives[0]);
        }

        if (isset($schema['allOf'])) {
            return self::union($schema);
        }

        return match ($schema['type'] ?? (isset($schema['properties']) ? 'object' : (isset($schema['items']) ? 'array' : null))) {
            'string' => 'x',
            'integer' => 1,
            'number' => 1.5,
            'boolean' => true,
            'array' => [self::for($schema['items'] ?? [])],
            'object' => self::object($schema),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    private static function object(array $schema): stdClass
    {
        $object = new stdClass;

        foreach ($schema['properties'] ?? [] as $name => $property) {
            $object->{$name} = self::for($property);
        }

        return $object;
    }

    /**
     * The properties of the schema itself and of every part of its allOf.
     *
     * @param  array<string, mixed>  $schema
     */
    private static function union(array $schema): stdClass
    {
        $union = self::object($schema);

        foreach ($schema['allOf'] as $part) {
            $example = self::for($part);

            if ($example instanceof stdClass) {
                foreach (get_object_vars($example) as $name => $value) {
                    $union->{$name} = $value;
                }
            }
        }

        return $union;
    }
}
