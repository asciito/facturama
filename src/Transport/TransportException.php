<?php

namespace Asciito\Facturama\Transport;

use RuntimeException;

/**
 * Facturama gave no answer. It keeps only a message: the original error is
 * not chained and the request is not kept, because both carry the headers.
 */
final class TransportException extends RuntimeException {}
