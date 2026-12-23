<?php

namespace Asciito\Facturama\Exceptions;

use Asciito\Facturama\Transport\Response;

/**
 * Facturama refused the credential (401 or 403). It is never retried.
 */
final class AuthenticationException extends FacturamaException
{
    public static function fromResponse(Response $response): self
    {
        return new self('Facturama refused the credentials.', $response->status(), $response->body());
    }
}
