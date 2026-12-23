<?php

namespace Asciito\Facturama\Data;

final readonly class Receiver
{
    public function __construct(
        public string $rfc,
        public string $name,
        public string $fiscalRegime,
        public string $taxZipCode,
        public string $cfdiUse,
    ) {}

    /**
     * @return array{Rfc: string, Name: string, FiscalRegime: string, TaxZipCode: string, CfdiUse: string}
     */
    public function toArray(): array
    {
        return [
            'Rfc' => $this->rfc,
            'Name' => $this->name,
            'FiscalRegime' => $this->fiscalRegime,
            'TaxZipCode' => $this->taxZipCode,
            'CfdiUse' => $this->cfdiUse,
        ];
    }
}
