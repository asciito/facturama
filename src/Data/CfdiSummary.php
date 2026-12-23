<?php

namespace Asciito\Facturama\Data;

/**
 * One result of the CFDI search (GET /cfdi?type=issuedLite).
 */
final readonly class CfdiSummary
{
    public function __construct(
        public string $id,
        public ?string $serie,
        public string $folio,
        public string $uuid,
        public string $status,
        public bool $isActive,
        public float $total,
        public string $rfc,
        public string $rfcIssuer,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['Id'],
            serie: is_string($data['Serie'] ?? null) && $data['Serie'] !== '' ? $data['Serie'] : null,
            folio: (string) $data['Folio'],
            uuid: (string) $data['Uuid'],
            status: (string) $data['Status'],
            isActive: (bool) $data['IsActive'],
            total: (float) $data['Total'],
            rfc: (string) $data['Rfc'],
            rfcIssuer: (string) $data['RfcIssuer'],
        );
    }
}
