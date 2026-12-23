<?php

namespace Asciito\Facturama\Data;

/**
 * A stamped CFDI as GET /api-lite/cfdis/{id} answers: its status
 * (active or canceled) and the fields that identify it.
 */
final readonly class CfdiDetails
{
    public function __construct(
        public string $id,
        public string $status,
        public ?string $serie,
        public string $folio,
        public string $date,
        public float $total,
        public string $uuid,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array{TaxStamp: array{Uuid: string}} $complement */
        $complement = $data['Complement'];

        return new self(
            id: (string) $data['Id'],
            status: (string) $data['Status'],
            serie: is_string($data['Serie'] ?? null) && $data['Serie'] !== '' ? $data['Serie'] : null,
            folio: (string) $data['Folio'],
            date: (string) $data['Date'],
            total: (float) $data['Total'],
            uuid: $complement['TaxStamp']['Uuid'],
        );
    }

    public function isCanceled(): bool
    {
        return $this->status === 'canceled';
    }
}
