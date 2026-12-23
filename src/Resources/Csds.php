<?php

namespace Asciito\Facturama\Resources;

use Asciito\Facturama\Attributes\Endpoint;
use Asciito\Facturama\Data\Csd;
use Asciito\Facturama\Exceptions\NotImplementedException;
use Asciito\Facturama\Resource;

/**
 * The CSD of each issuer RFC. The two reads of the spec, all() and find(),
 * are shells left unimplemented on purpose: Facturama answers them with the
 * private keys and their passwords, and no answer of the SDK carries a secret.
 */
final class Csds extends Resource
{
    #[Endpoint('POST', '/api-lite/csds', 'CsdsLite_Post')]
    public function register(#[\SensitiveParameter] Csd $csd): void
    {
        $this->send(__FUNCTION__, options: $csd->toArray());
    }

    /**
     * Facturama answers 304 when the CSD did not change; that is a success.
     */
    #[Endpoint('PUT', '/api-lite/csds/{rfc}', 'CsdsLite_Put')]
    public function update(#[\SensitiveParameter] Csd $csd): void
    {
        $this->send(__FUNCTION__, ['rfc' => $csd->rfc], $csd->toArray());
    }

    #[Endpoint('DELETE', '/api-lite/csds/{rfc}', 'CsdsLite_Delete')]
    public function delete(string $rfc): void
    {
        $this->send(__FUNCTION__, ['rfc' => $rfc]);
    }

    /**
     * Obtiene los CSD Cargados
     *
     * Facturama answers with the private key and the password of every CSD: never
     * log, store nor show the answer.
     *
     * @return mixed list<TaxEntityCsdViewModel> (200)
     */
    #[Endpoint('GET', '/api-lite/csds', 'CsdsLite_GetAll')]
    public function all(): mixed
    {
        throw NotImplementedException::for('CsdsLite_GetAll', 'GET', '/api-lite/csds');
    }

    /**
     * Obtiene el CSD a partir del RFC
     *
     * Facturama answers with the private key and the password of the CSD: never
     * log, store nor show the answer.
     *
     * @return mixed binary (200)
     */
    #[Endpoint('GET', '/api-lite/csds/{rfc}', 'CsdsLite_Get')]
    public function find(string $rfc): mixed
    {
        throw NotImplementedException::for('CsdsLite_Get', 'GET', '/api-lite/csds/{rfc}');
    }
}
