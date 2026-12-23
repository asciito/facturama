<?php

namespace Asciito\Facturama\Data;

final readonly class Issuer
{
    public function __construct(
        public string $rfc,
        public string $name,
        public string $fiscalRegime,
    ) {}

    /**
     * @return array{Rfc: string, Name: string, FiscalRegime: string}
     */
    public function toArray(): array
    {
        return [
            'Rfc' => $this->rfc,
            'Name' => $this->name,
            'FiscalRegime' => $this->fiscalRegime,
        ];
    }
}
