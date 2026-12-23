<?php

namespace Asciito\Facturama\Data;

/**
 * The period a global invoice to the general public covers.
 */
final readonly class GlobalInformation
{
    public function __construct(
        public string $periodicity,
        public string $months,
        public string $year,
    ) {}

    /**
     * @return array{Periodicity: string, Months: string, Year: string}
     */
    public function toArray(): array
    {
        return [
            'Periodicity' => $this->periodicity,
            'Months' => $this->months,
            'Year' => $this->year,
        ];
    }
}
