<?php

namespace Asciito\Facturama\Exceptions;

use Asciito\Facturama\Transport\Response;
use Asciito\Facturama\Transport\TransportException;

/**
 * Facturama failed or could not be reached after every retry: a 5xx, a
 * timeout or a lost connection. The call may be tried again later.
 */
final class ServerException extends FacturamaException
{
    public static function fromResponse(Response $response): self
    {
        return new self("Facturama answered {$response->status()}.", $response->status(), $response->body());
    }

    /**
     * Only the message is kept, without its URLs: the one of the request can
     * carry the RFC of the issuer or the receiver in its path or query.
     */
    public static function fromConnection(TransportException $exception): self
    {
        $reason = preg_replace('~\s*\(see https?://[^)\s]*\)|(\s+for)?\s*https?://\S+~i', '', $exception->getMessage());

        return new self("Facturama could not be reached: {$reason}");
    }
}
