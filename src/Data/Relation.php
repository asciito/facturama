<?php

namespace Asciito\Facturama\Data;

/**
 * The CFDI a new one relates to (a credit note to its invoices), by the
 * SAT relation type and their UUID.
 */
final readonly class Relation
{
    /**
     * @param  list<string>  $cfdis  the UUID of each related CFDI
     */
    public function __construct(
        public string $type,
        public array $cfdis,
    ) {}

    /**
     * @return array{Type: string, Cfdis: list<array{Uuid: string}>}
     */
    public function toArray(): array
    {
        return [
            'Type' => $this->type,
            'Cfdis' => array_map(fn (string $uuid) => ['Uuid' => $uuid], $this->cfdis),
        ];
    }
}
