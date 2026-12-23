<?php

namespace Asciito\Facturama\Resources;

use Asciito\Facturama\Attributes\Endpoint;
use Asciito\Facturama\Data\ReceiverValidation;
use Asciito\Facturama\Data\TaxCertificate;
use Asciito\Facturama\Resource;

/**
 * The receivers of a CFDI, checked against the SAT.
 */
final class Customers extends Resource
{
    #[Endpoint('POST', '/customers/validate', 'Customer_ValidateCustomer')]
    public function validate(string $rfc, string $name, string $zipCode, string $fiscalRegime): ReceiverValidation
    {
        return ReceiverValidation::fromArray((array) $this->send(__FUNCTION__, options: [
            'Rfc' => $rfc,
            'Name' => $name,
            'ZipCode' => $zipCode,
            'FiscalRegime' => $fiscalRegime,
        ])->json());
    }

    /**
     * Reads a Constancia de Situación Fiscal. Each reading costs a folio and
     * the sandbox does not support it. Facturama serves it but its spec does
     * not list it, so its endpoint has no operationId.
     *
     * @param  string  $pdf  the binary content of the PDF
     */
    #[Endpoint('POST', '/cif')]
    public function readTaxCertificate(#[\SensitiveParameter] string $pdf): TaxCertificate
    {
        return TaxCertificate::fromArray((array) $this->send(__FUNCTION__, options: [
            'CifBase64' => base64_encode($pdf),
            'Type' => '0',
        ])->json());
    }

    /**
     * Obtiene el catálogo de productos y servicios paginado
     * (versión octubre de 2020, sucesión del original /product)
     *
     * @param  array{
     *     start?: int,
     *     length?: int,
     *     search?: string,
     *     orderBy?: string,
     *     orderAsc?: bool,
     *     draw?: int,
     * }  $options
     * Answers {recordsTotal, recordsFiltered, data} (the spec says a list).
     * orderAsc goes as "true" or "false" in the query.
     * @return array{recordsTotal: int, recordsFiltered: int, data: list<array<string, mixed>>}
     */
    #[Endpoint('GET', '/customers', 'Client_GetPaginated', query: ['start', 'length', 'search', 'orderBy', 'orderAsc', 'draw'])]
    public function paginate(array $options = []): array
    {
        $options = array_merge(['start' => 0, 'length' => 100, 'orderAsc' => true], $options);
        $options['orderAsc'] = $options['orderAsc'] ? 'true' : 'false';

        /** @var array{recordsTotal: int, recordsFiltered: int, data: list<array<string, mixed>>} */
        return (array) $this->send(__FUNCTION__, options: $options)->json();
    }

    /**
     * Obtiener cliente por Id. An unknown id is a 404, thrown as a ValidationException.
     *
     * @return array<string, mixed>
     */
    #[Endpoint('GET', '/Client/{id}', 'Client_Get')]
    public function find(string $id): array
    {
        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, ['id' => $id])->json();
    }

    /**
     * Actualiza la información del cliente.
     *
     * @param  array{
     *     Address?: array<string, mixed>,
     *     Rfc: string,
     *     Name: string,
     *     FiscalRegime?: string,
     *     CfdiUse: string,
     *     TaxResidence?: string,
     *     NumRegIdTrib?: string,
     *     Id?: string,
     *     Email: string,
     *     EmailOp1?: string,
     *     EmailOp2?: string,
     * }  $customer
     */
    #[Endpoint('PUT', '/Client/{id}', 'Client_Put', retry: false)]
    public function update(string $id, array $customer): void
    {
        $this->send(__FUNCTION__, ['id' => $id], $customer);
    }

    /**
     * Elimina el cliente. Answers the deleted customer (200).
     *
     * @return array<string, mixed>
     */
    #[Endpoint('DELETE', '/Client/{id}', 'Client_Delete', retry: false)]
    public function delete(string $id): array
    {
        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, ['id' => $id])->json();
    }

    /**
     * Obtiene una lista de los Clientes del Usuario filtrando por palabra clave
     *
     * @param  string  $keyword  an RFC or a name, at least 4 characters
     * @return list<array<string, mixed>>
     */
    #[Endpoint('GET', '/Client', 'Client_GetByKeyword', query: ['keyword'])]
    public function search(string $keyword): array
    {
        /** @var list<array<string, mixed>> */
        return (array) $this->send(__FUNCTION__, options: ['keyword' => $keyword])->json();
    }

    /**
     * Crea un nuevo cliente. Facturama answers 201 (the spec says 200).
     *
     * @param  array{
     *     Address?: array<string, mixed>,
     *     Rfc: string,
     *     Name: string,
     *     FiscalRegime?: string,
     *     CfdiUse: string,
     *     TaxResidence?: string,
     *     NumRegIdTrib?: string,
     *     Id?: string,
     *     Email: string,
     *     EmailOp1?: string,
     *     EmailOp2?: string,
     * }  $customer
     * @return array<string, mixed>
     */
    #[Endpoint('POST', '/Client', 'Client_Post', retry: false)]
    public function create(array $customer): array
    {
        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, options: $customer)->json();
    }

    /**
     * Obtiene información actual del RFC. Not proven in the sandbox: it answers
     * 500 for a valid RFC and 400 for a malformed one, so the shape below is the
     * documented one.
     *
     * @return array{Cancelado: bool, MensajeError: ?string, Rfc: ?string, RfcLocalizado: bool, Subcontratacion: bool, UnidadSNCF: bool}
     */
    #[Endpoint('GET', '/client/status', 'Client_ValidateRfc', query: ['rfc'])]
    public function rfcStatus(string $rfc): array
    {
        /** @var array{Cancelado: bool, MensajeError: ?string, Rfc: ?string, RfcLocalizado: bool, Subcontratacion: bool, UnidadSNCF: bool} */
        return (array) $this->send(__FUNCTION__, options: ['rfc' => $rfc])->json();
    }
}
