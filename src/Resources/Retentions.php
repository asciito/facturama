<?php

namespace Asciito\Facturama\Resources;

use Asciito\Facturama\Attributes\Endpoint;
use Asciito\Facturama\Data\File;
use Asciito\Facturama\Resource;

/**
 * Facturama calls on retentions.
 */
final class Retentions extends Resource
{
    /**
     * Crea un CFDi de retención
     *
     * @param  array{
     *     FolioInt?: string,
     *     Folio?: string,
     *     FechaExp: string,
     *     CveRetenc: string,
     *     DescRetenc?: string,
     *     Emisor: array<string, mixed>,
     *     Receptor: array<string, mixed>,
     *     Periodo: array<string, mixed>,
     *     Totales: array<string, mixed>,
     *     Complemento?: array<string, mixed>,
     *     Id?: string,
     *     CadenaOriginal?: string,
     *     IsCanceled?: bool,
     *     Sello?: string,
     *     LugarExpRetenc: string,
     * }  $retention
     * Stamping a retention is not validated in the sandbox.
     * @return array<string, mixed> Retenciones
     */
    #[Endpoint('POST', '/api/2/retenciones', 'Retencionesv2_Post', retry: false)]
    public function create(array $retention): array
    {
        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, options: $retention)->json();
    }

    /**
     * Obtiene el detalle del CFDi con el id y tipo seleccionado
     *
     * Sandbox: an unknown id is a 404 without a body (a ValidationException);
     * a found retention is not validated.
     *
     * @return array<string, mixed> Retenciones2
     */
    #[Endpoint('GET', '/Retenciones/{id}', 'Retenciones_Get')]
    public function find(string $id): array
    {
        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, ['id' => $id])->json();
    }

    /**
     * Cancela CFDi de retención.
     * The spec says binary; the answer is decoded as JSON. Not validated in
     * the sandbox.
     *
     * @param  array{motive?: string, uuidReplacement?: string}  $options
     * @return array<string, mixed>
     */
    #[Endpoint('DELETE', '/Retenciones/{id}', 'Retenciones_Delete', query: ['motive', 'uuidReplacement'], retry: false)]
    public function cancel(string $id, array $options = []): array
    {
        $options = array_merge(['motive' => '02'], $options);

        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, ['id' => $id], $options)->json();
    }

    /**
     * Descarga la Retencion en xml, pdf o html
     *
     * $format is xml, pdf or html. Sandbox: an unknown id is a 404 without a
     * body (a ValidationException); a real download is not validated.
     */
    #[Endpoint('GET', '/api/retenciones/{id}/{format}', 'Retenciones_DownloadByFormat')]
    public function download(string $id, string $format): File
    {
        return File::fromArray((array) $this->send(__FUNCTION__, ['id' => $id, 'format' => $format])->json());
    }
}
