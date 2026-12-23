<?php

namespace Asciito\Facturama\Data;

/**
 * One entry of a SAT catalog: its key, its name and the fields that only
 * some catalogs have (Natural and Moral, ShortName, Decimals…).
 */
final readonly class CatalogItem
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public string $value,
        public string $name,
        public array $attributes = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            value: (string) $data['Value'],
            name: (string) $data['Name'],
            attributes: array_diff_key($data, ['Value' => true, 'Name' => true]),
        );
    }
}
