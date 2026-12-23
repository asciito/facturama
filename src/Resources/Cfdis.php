<?php

namespace Asciito\Facturama\Resources;

use Asciito\Facturama\Attributes\Endpoint;
use Asciito\Facturama\Data\CancellationResult;
use Asciito\Facturama\Data\CfdiDetails;
use Asciito\Facturama\Data\CfdiRequest;
use Asciito\Facturama\Data\CfdiSummary;
use Asciito\Facturama\Data\File;
use Asciito\Facturama\Data\SatStatus;
use Asciito\Facturama\Data\StampedCfdi;
use Asciito\Facturama\Resource;
use InvalidArgumentException;

/**
 * The CFDI an issuer stamps through Facturama.
 */
final class Cfdis extends Resource
{
    /**
     * The SAT cancellation motives: 01 with errors and a replacement, 02 with
     * errors and no replacement, 03 the operation did not happen, 04 a nominative
     * operation in a global invoice.
     */
    private const array CANCELLATION_MOTIVES = ['01', '02', '03', '04'];

    /**
     * Facturama answers 201 for a new CFDI and 208 with the CFDI already
     * stamped when the folio and date repeat, so a retry never stamps twice.
     */
    #[Endpoint('POST', '/api-lite/4/cfdis', 'CfdisLitev4_CreateCfdiLite')]
    public function create(CfdiRequest $cfdi): StampedCfdi
    {
        $response = $this->send(__FUNCTION__, options: $cfdi->toArray());

        return StampedCfdi::fromArray((array) $response->json(), alreadyStamped: $response->status() === 208);
    }

    #[Endpoint('GET', '/api-lite/cfdis/{id}', 'CfdisLite_Get')]
    public function find(string $id): CfdiDetails
    {
        return CfdiDetails::fromArray((array) $this->send(__FUNCTION__, ['id' => $id])->json());
    }

    /**
     * Looks a folio up before retrying a request that timed out. The search
     * matches more than the exact folio, so only the result with that folio
     * (and that serie, when given) counts. Facturama serves it but its spec
     * does not list it, so its endpoint has no operationId.
     */
    #[Endpoint('GET', '/cfdi', query: ['type', 'folioStart', 'folioEnd', 'rfcIssuer'])]
    public function findByFolio(string $issuerRfc, string $folio, ?string $serie = null): ?CfdiSummary
    {
        $results = $this->send(__FUNCTION__, options: [
            'type' => 'issuedLite',
            'folioStart' => $folio,
            'folioEnd' => $folio,
            'rfcIssuer' => $issuerRfc,
        ])->json();

        foreach (is_array($results) ? $results : [] as $result) {
            $summary = CfdiSummary::fromArray((array) $result);

            if ($summary->folio === $folio && ($serie === null || $summary->serie === $serie)) {
                return $summary;
            }
        }

        return null;
    }

    #[Endpoint('GET', '/cfdi/pdf/issuedLite/{id}', 'Cfdi_GetInvoiceByFormat')]
    public function pdf(string $id): File
    {
        return $this->file(__FUNCTION__, $id);
    }

    #[Endpoint('GET', '/cfdi/xml/issuedLite/{id}', 'Cfdi_GetInvoiceByFormat')]
    public function xml(string $id): File
    {
        return $this->file(__FUNCTION__, $id);
    }

    /**
     * Facturama does not check the motive nor the replacement, so they are
     * checked here: the motive is 01 to 04, and the replacement UUID goes
     * with 01 only.
     *
     * @throws InvalidArgumentException
     */
    #[Endpoint('DELETE', '/api-lite/cfdis/{id}', 'CfdisLite_Delete', query: ['motive', 'uuidReplacement'])]
    public function cancel(string $id, string $motive, ?string $replacementUuid = null): CancellationResult
    {
        if (! in_array($motive, self::CANCELLATION_MOTIVES, true)) {
            throw new InvalidArgumentException("Unknown cancellation motive [{$motive}].");
        }

        if ($motive === '01' && ($replacementUuid === null || $replacementUuid === '')) {
            throw new InvalidArgumentException('Motive 01 requires the UUID of the replacement CFDI.');
        }

        if ($motive !== '01' && $replacementUuid !== null) {
            throw new InvalidArgumentException("Motive {$motive} takes no replacement CFDI.");
        }

        $response = $this->send(__FUNCTION__, ['id' => $id], [
            'motive' => $motive,
            'uuidReplacement' => $replacementUuid,
        ]);

        return CancellationResult::fromArray((array) $response->json());
    }

    #[Endpoint('GET', '/acuse/pdf/issuedLite/{id}', 'Cfdi_GetAccuseByFormat')]
    public function cancellationAck(string $id): File
    {
        return $this->file(__FUNCTION__, $id);
    }

    #[Endpoint('GET', '/cfdi/status', 'Cfdi_GetStatus', query: ['uuid', 'issuerRfc', 'receiverRfc', 'total'])]
    public function status(string $uuid, string $issuerRfc, string $receiverRfc, string $total): SatStatus
    {
        return SatStatus::fromArray((array) $this->send(__FUNCTION__, options: [
            'uuid' => $uuid,
            'issuerRfc' => $issuerRfc,
            'receiverRfc' => $receiverRfc,
            'total' => $total,
        ])->json());
    }

    /**
     * Sends the endpoint of the public method that calls it for the CFDI
     * with that id and reads the file.
     */
    private function file(string $method, string $id): File
    {
        return File::fromArray((array) $this->send($method, ['id' => $id])->json());
    }

    /**
     * The detail of a stamped CFDI of the v4 API (sandbox-proved): Id, CfdiType,
     * Type, Serie, Folio, Date, CertNumber, PaymentTerms, PaymentMethod,
     * ExpeditionPlace, Currency, Subtotal, Discount, Total, Issuer, Receiver,
     * Items, Taxes, Complement, Status, OriginalString and more. An unknown id
     * is a 404, thrown as a ValidationException.
     *
     * @return array<string, mixed>
     */
    #[Endpoint('GET', '/api-lite/4/cfdis/{cfdiId}', 'CfdisLitev4_GetInvoiceDetails')]
    public function details(string $cfdiId): array
    {
        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, ['cfdiId' => $cfdiId])->json();
    }

    /**
     * The XML of a stamped CFDI of the v4 API with its UUID (sandbox-proved).
     * The spec says binary; Facturama answers JSON.
     *
     * @return array{Uuid: string, XmlBase64: string}
     */
    #[Endpoint('GET', '/api-lite/4/cfdis/xml/{cfdiId}', 'CfdisLitev4_GetInvoiceXml')]
    public function detailsXml(string $cfdiId): array
    {
        /** @var array{Uuid: string, XmlBase64: string} */
        return (array) $this->send(__FUNCTION__, ['cfdiId' => $cfdiId])->json();
    }

    /**
     * Envia el CFDi por email. The keys go in the query and the body is empty;
     * CfdiType is issuedLite unless given. Not recorded in the sandbox (it
     * would send a real email): not validated.
     *
     * @param  array{
     *     CfdiType?: string,
     *     Subject?: string,
     *     Comments?: string,
     *     IssuerEmail?: string,
     *     IncludePayBtn?: string,
     * }  $options
     * @return array<string, mixed> ResponseMailViewModel
     */
    #[Endpoint('POST', '/Cfdi', 'Cfdi_SendEmail', query: ['CfdiType', 'CfdiId', 'Email', 'Subject', 'Comments', 'IssuerEmail', 'IncludePayBtn'], retry: false)]
    public function sendByEmail(string $cfdiId, string $email, array $options = []): array
    {
        $options = array_merge(['CfdiType' => 'issuedLite'], $options, ['CfdiId' => $cfdiId, 'Email' => $email]);

        /** @var array<string, mixed> */
        return (array) $this->send(__FUNCTION__, options: $options)->json();
    }
}
