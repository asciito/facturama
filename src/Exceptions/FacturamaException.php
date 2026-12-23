<?php

namespace Asciito\Facturama\Exceptions;

use RuntimeException;

/**
 * A call to Facturama that did not succeed. It keeps the status and the raw
 * body of the answer, never the request, its headers or the credential.
 */
class FacturamaException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?string $body = null,
    ) {
        parent::__construct($message);
    }
}
