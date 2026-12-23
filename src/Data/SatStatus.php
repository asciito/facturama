<?php

namespace Asciito\Facturama\Data;

/**
 * The status of a CFDI before the SAT ("Vigente", "Cancelado") and whether
 * it can be canceled. The sandbox simulates it.
 */
final readonly class SatStatus
{
    public function __construct(
        public string $status,
        public string $isCancelable,
        public string $uuid,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            status: (string) $data['Status'],
            isCancelable: (string) $data['IsCancelable'],
            uuid: (string) $data['Uuid'],
        );
    }
}
