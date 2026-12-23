<?php

namespace Asciito\Facturama\Data;

/**
 * What the SAT says about a receiver: whether its RFC exists and whether
 * the name, zip code and fiscal regime given match it.
 */
final readonly class ReceiverValidation
{
    public function __construct(
        public bool $existRfc,
        public bool $matchName,
        public bool $matchZipCode,
        public bool $matchFiscalRegime,
        public bool $isValid,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            existRfc: (bool) $data['ExistRfc'],
            matchName: (bool) $data['MatchName'],
            matchZipCode: (bool) $data['MatchZipCode'],
            matchFiscalRegime: (bool) $data['MatchFiscalRegime'],
            isValid: (bool) $data['IsValid'],
        );
    }
}
