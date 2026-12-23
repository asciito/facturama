<?php

namespace Asciito\Facturama\Data;

/**
 * The fiscal data read from a Constancia de Situación Fiscal PDF.
 */
final readonly class TaxCertificate
{
    public function __construct(
        public string $rfc,
        public string $taxName,
        public string $taxRegimeCode,
        public string $zipCode,
        public ?string $status,
        public ?string $email,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            rfc: (string) $data['Rfc'],
            taxName: (string) $data['TaxName'],
            taxRegimeCode: (string) $data['TaxRegimeCode'],
            zipCode: (string) $data['ZipCode'],
            status: self::optional($data['Status'] ?? null),
            email: self::optional($data['Email'] ?? null),
        );
    }

    private static function optional(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
