<?php

namespace Asciito\Facturama\Tests;

use InvalidArgumentException;
use stdClass;

/**
 * Checks a decoded JSON answer against a response schema written by
 * bin/spec fixtures. It checks only the shape of what is received: the
 * keywords that describe what is sent are ignored, and a keyword it does not
 * know throws instead of passing in silence.
 *
 * One choice departs from strict JSON Schema: the parts of an allOf share
 * the properties they declare, so the additionalProperties: false of one part
 * does not refuse a property another part declares (the spec composes its
 * models that way). Decode the answer with objects so that {} and [] stay
 * apart.
 */
final class SchemaValidator
{
    private const CHECKED = ['type', 'nullable', 'required', 'properties', 'items', 'enum', 'additionalProperties', 'oneOf', 'anyOf', 'allOf', 'x-recursive'];

    private const IGNORED = ['format', 'pattern', 'minLength', 'maxLength', 'minimum', 'maximum', 'description', 'title'];

    /**
     * Each error with the path where it happens, as `$.Items[0].Taxes:
     * expected array, got null`.
     *
     * @param  array<string, mixed>  $schema
     * @return list<string>
     */
    public static function errors(mixed $value, array $schema, string $at = '$'): array
    {
        return self::check($value, $schema, $at, []);
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  list<string>  $siblingKeys  the properties the other parts of an allOf declare
     * @return list<string>
     */
    private static function check(mixed $value, array $schema, string $at, array $siblingKeys): array
    {
        foreach (array_keys($schema) as $keyword) {
            if (! in_array($keyword, self::CHECKED, true) && ! in_array($keyword, self::IGNORED, true) && ! str_starts_with($keyword, 'x-')) {
                throw new InvalidArgumentException("Unknown schema keyword \"{$keyword}\" at {$at}.");
            }
        }

        if (isset($schema['x-recursive']) || ($value === null && ($schema['nullable'] ?? false) === true)) {
            return [];
        }

        if (isset($schema['type']) && ! self::hasType($value, $schema['type'])) {
            return ["{$at}: expected {$schema['type']}, got ".self::typeOf($value)];
        }

        if (isset($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            return ["{$at}: ".self::export($value).' is not one of '.implode(', ', array_map(self::export(...), $schema['enum']))];
        }

        $errors = [];
        $kind = self::typeOf($value);

        if (isset($schema['allOf'])) {
            $keys = [...$siblingKeys, ...self::declaredKeys($schema)];

            foreach ($schema['allOf'] as $part) {
                array_push($errors, ...self::check($value, $part, $at, $keys));
            }
        }

        $alternatives = $schema['oneOf'] ?? $schema['anyOf'] ?? null;

        if ($alternatives !== null) {
            array_push($errors, ...self::closest($value, $alternatives, $at, $siblingKeys));
        }

        if ($kind === 'array' && is_array($value) && isset($schema['items'])) {
            foreach ($value as $index => $item) {
                array_push($errors, ...self::check($item, $schema['items'], "{$at}[{$index}]", []));
            }
        }

        if ($kind === 'object') {
            array_push($errors, ...self::checkObject(is_object($value) ? get_object_vars($value) : (array) $value, $schema, $at, $siblingKeys));
        }

        return $errors;
    }

    /**
     * @param  array<array-key, mixed>  $value
     * @param  array<string, mixed>  $schema
     * @param  list<string>  $siblingKeys
     * @return list<string>
     */
    private static function checkObject(array $value, array $schema, string $at, array $siblingKeys): array
    {
        $errors = [];
        $properties = $schema['properties'] ?? [];

        foreach ($schema['required'] ?? [] as $key) {
            if (! array_key_exists($key, $value)) {
                $errors[] = "{$at}.{$key}: is required";
            }
        }

        foreach ($value as $key => $item) {
            if (isset($properties[$key])) {
                array_push($errors, ...self::check($item, $properties[$key], "{$at}.{$key}", []));
            } elseif (in_array((string) $key, $siblingKeys, true)) {
                continue;
            } elseif (($schema['additionalProperties'] ?? true) === false) {
                $errors[] = "{$at}.{$key}: is not in the schema";
            } elseif (is_array($schema['additionalProperties'] ?? null)) {
                array_push($errors, ...self::check($item, $schema['additionalProperties'], "{$at}.{$key}", []));
            }
        }

        return $errors;
    }

    /**
     * No error when one alternative matches; otherwise the errors of the
     * alternative closest to the value (the first one on a tie).
     *
     * @param  list<array<string, mixed>>  $alternatives
     * @param  list<string>  $siblingKeys
     * @return list<string>
     */
    private static function closest(mixed $value, array $alternatives, string $at, array $siblingKeys): array
    {
        $closest = null;

        foreach ($alternatives as $alternative) {
            $errors = self::check($value, $alternative, $at, $siblingKeys);

            if ($errors === []) {
                return [];
            }

            if ($closest === null || count($errors) < count($closest)) {
                $closest = $errors;
            }
        }

        return $closest ?? [];
    }

    /**
     * The properties declared by the parts of an allOf, so that the
     * additionalProperties of one part does not refuse those of another.
     *
     * @param  array<string, mixed>  $schema
     * @return list<string>
     */
    private static function declaredKeys(array $schema): array
    {
        $keys = array_map('strval', array_keys($schema['properties'] ?? []));

        foreach ([...$schema['allOf'] ?? [], ...$schema['oneOf'] ?? [], ...$schema['anyOf'] ?? []] as $part) {
            array_push($keys, ...self::declaredKeys($part));
        }

        return $keys;
    }

    private static function hasType(mixed $value, string $type): bool
    {
        if (! in_array($type, ['string', 'integer', 'number', 'boolean', 'array', 'object'], true)) {
            throw new InvalidArgumentException("Unknown schema type \"{$type}\".");
        }

        $kind = self::typeOf($value);

        return $kind === $type || ($type === 'number' && $kind === 'integer');
    }

    /**
     * The JSON type of a decoded value. A stdClass or an array with string
     * keys is an object and a list is an array, the empty one included: decode
     * an answer with objects (json_decode without $associative) so that {} and
     * [] stay apart.
     */
    private static function typeOf(mixed $value): string
    {
        return match (true) {
            $value === null => 'null',
            is_bool($value) => 'boolean',
            is_int($value) => 'integer',
            is_float($value) => 'number',
            is_string($value) => 'string',
            is_array($value) && array_is_list($value) => 'array',
            is_array($value), $value instanceof stdClass => 'object',
            default => get_debug_type($value),
        };
    }

    private static function export(mixed $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
