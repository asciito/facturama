<?php

namespace Asciito\Facturama\Data;

/**
 * A tax of one item: transferred, or withheld when isRetention is true.
 */
final readonly class Tax
{
    public function __construct(
        public string $name,
        public float $base,
        public float $rate,
        public float $total,
        public bool $isRetention = false,
        public bool $isFederalTax = true,
    ) {}

    /**
     * @return array{Name: string, Base: float, Rate: float, Total: float, IsRetention: bool, IsFederalTax: bool}
     */
    public function toArray(): array
    {
        return [
            'Name' => $this->name,
            'Base' => $this->base,
            'Rate' => $this->rate,
            'Total' => $this->total,
            'IsRetention' => $this->isRetention,
            'IsFederalTax' => $this->isFederalTax,
        ];
    }
}
