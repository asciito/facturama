<?php

namespace Asciito\Facturama\Resources;

use Asciito\Facturama\Attributes\Endpoint;
use Asciito\Facturama\Resource;

/**
 * Facturama calls on web cfdis.
 */
final class WebCfdis extends Resource
{
    /**
     * Crea un cfdi de emision.
     *
     * @param  array{
     *     NameId?: int,
     *     Date?: string,
     *     Serie?: string,
     *     PaymentAccountNumber?: string,
     *     CurrencyExchangeRate?: float,
     *     Currency?: string,
     *     Confirmation?: string,
     *     ExpeditionPlace: string,
     *     Exportation?: string,
     *     PaymentConditions?: string,
     *     Relations?: array<string, mixed>,
     *     GlobalInformation?: array<string, mixed>,
     *     IsInvoice?: bool,
     *     IdCfdi?: string,
     *     Folio?: string,
     *     CfdiType: string,
     *     PaymentForm?: string,
     *     PaymentMethod?: string,
     *     Receiver: array<string, mixed>,
     *     Items?: list<mixed>,
     *     Complemento?: array<string, mixed>,
     *     Observations?: string,
     *     OrderNumber?: string,
     *     PaymentBankName?: string,
     *     IdTaxEntityBankAccounts?: string,
     * }  $cfdi
     * Sandbox: the test account cannot stamp here (its fiscal profile has no
     * CSD): ExpeditionPlace must be the zip code of a branch office and Serie
     * must exist there, then 400 "el certificado no puede ser nulo"; an
     * incomplete body is a 400 with ModelState. Stamping is not validated.
     * @return array<string, mixed> CfdiInfoModel
     */
    #[Endpoint('POST', '/api/3/cfdis', 'Cfdisv3_Post', retry: false)]
    public function create(array $cfdi): array
    {
        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, options: $cfdi)->json();
    }

    /**
     * Obtiene el detalle del CFDi con el id y tipo seleccionado
     *
     * $type is issued, received or payroll. Sandbox: an unknown id is a 400
     * "El id … no es válido" (a ValidationException); a found CFDI is not
     * validated.
     *
     * @return array<string, mixed> CfdiInfoModel
     */
    #[Endpoint('GET', '/cfdi/{id}', 'Cfdi_Get', query: ['type'])]
    public function find(string $id, string $type = 'issued'): array
    {
        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, ['id' => $id], ['type' => $type])->json();
    }

    /**
     * Cancela un CFDI (Version 2018 - Actualizado para 2022 con Motivo de
     * cancelación)
     * En el caso de que se requiera autorizacion, realiza la petición
     * Not validated in the sandbox (there is nothing stamped to cancel).
     *
     * @param  array{type?: string, motive?: string, uuidReplacement?: string}  $options
     * @return array<string, mixed> CancelationViewModel
     */
    #[Endpoint('DELETE', '/cfdi/{id}', 'Cfdi_Delete', query: ['type', 'motive', 'uuidReplacement'], retry: false)]
    public function cancel(string $id, array $options = []): array
    {
        $options = array_merge(['type' => 'issued', 'motive' => '02'], $options);

        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, ['id' => $id], $options)->json();
    }
}
