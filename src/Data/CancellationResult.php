<?php

namespace Asciito\Facturama\Data;

/**
 * The answer to a cancellation. Facturama sends the UUID in upper case; it
 * is kept in lower case, as the stamp has it. The acknowledgement XML only
 * comes here: Facturama serves the acknowledgement as a PDF alone.
 */
final readonly class CancellationResult
{
    public function __construct(
        public string $status,
        public string $message,
        public string $isCancelable,
        public string $uuid,
        public ?string $requestDate,
        public ?string $cancelationDate,
        public ?string $acknowledgementXml,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $acknowledgement = $data['AcuseXmlBase64'] ?? null;

        return new self(
            status: (string) $data['Status'],
            message: (string) $data['Message'],
            isCancelable: (string) $data['IsCancelable'],
            uuid: strtolower((string) $data['Uuid']),
            requestDate: self::optional($data['RequestDate'] ?? null),
            cancelationDate: self::optional($data['CancelationDate'] ?? null),
            acknowledgementXml: is_string($acknowledgement) && $acknowledgement !== ''
                ? (string) base64_decode($acknowledgement, true)
                : null,
        );
    }

    private static function optional(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
