<?php

namespace Asciito\Facturama\Transport;

/**
 * Sends one request and hands back the answer. Retries, the time limits'
 * values and the mapping of errors to exceptions belong to the Client.
 */
interface Transport
{
    /**
     * Returns the answer with any status: a 4xx or a 5xx is never thrown.
     *
     * @throws TransportException When there was no answer: a timeout, a lost connection or an unknown host.
     */
    public function send(Request $request): Response;
}
