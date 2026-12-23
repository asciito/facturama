<?php

namespace Asciito\Facturama\Data;

/**
 * One item of a CFDI. Amounts come already rounded by the caller; Facturama
 * adds up the CFDI totals from them.
 */
final readonly class Item
{
    /**
     * @param  list<Tax>  $taxes
     */
    public function __construct(
        public string $productCode,
        public string $unitCode,
        public string $description,
        public float $quantity,
        public float $unitPrice,
        public float $subtotal,
        public string $taxObject,
        public float $total,
        public array $taxes = [],
        public ?string $unit = null,
        public ?string $identificationNumber = null,
        public ?float $discount = null,
    ) {}

    /**
     * The Taxes node is left out when there are no taxes: Facturama rejects
     * an empty one for a concept with TaxObject 01, 03, 04 or 05.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'ProductCode' => $this->productCode,
            'IdentificationNumber' => $this->identificationNumber,
            'Description' => $this->description,
            'UnitCode' => $this->unitCode,
            'Unit' => $this->unit,
            'UnitPrice' => $this->unitPrice,
            'Quantity' => $this->quantity,
            'Subtotal' => $this->subtotal,
            'Discount' => $this->discount,
            'TaxObject' => $this->taxObject,
            'Taxes' => $this->taxes === [] ? null : array_map(fn (Tax $tax) => $tax->toArray(), $this->taxes),
            'Total' => $this->total,
        ], fn (mixed $value) => $value !== null);
    }
}
