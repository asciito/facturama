<?php

namespace Asciito\Facturama\Data;

/**
 * A CFDI Facturama stamped: its id, the UUID of the stamp and the XML
 * decoded. alreadyStamped says the answer was a 208, the CFDI stamped
 * before for the same folio and date.
 */
final readonly class StampedCfdi
{
    public function __construct(
        public string $id,
        public string $uuid,
        public string $xml,
        public string $stampedAt,
        public string $originalString,
        public bool $alreadyStamped,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data, bool $alreadyStamped = false): self
    {
        /** @var array<string, mixed> $taxStamp */
        $taxStamp = is_array($data['TaxStamp'] ?? null) ? $data['TaxStamp'] : [];

        return new self(
            id: (string) $data['Id'],
            uuid: (string) $taxStamp['Uuid'],
            xml: (string) base64_decode((string) $data['XmlBase64'], true),
            stampedAt: (string) $taxStamp['Date'],
            originalString: (string) $data['OriginalString'],
            alreadyStamped: $alreadyStamped,
        );
    }
}
