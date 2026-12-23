<?php

namespace Asciito\Facturama\Data;

/**
 * A file Facturama sends in base64 (the PDF or XML of a CFDI, or the
 * cancellation acknowledgement), with its content decoded.
 */
final readonly class File
{
    public function __construct(
        public string $contentType,
        public string $content,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            contentType: (string) $data['ContentType'],
            content: (string) base64_decode((string) $data['Content'], true),
        );
    }
}
