<?php

namespace Asciito\Facturama\Exceptions;

use LogicException;

/**
 * A resource method written by bin/spec scaffold that nobody implemented
 * yet. It is a gap in the SDK, not an answer of Facturama.
 */
final class NotImplementedException extends LogicException
{
    public static function for(string $operationId, string $method, string $path): self
    {
        return new self("{$operationId} ({$method} {$path}) is not implemented yet.");
    }
}
