<?php

namespace Asciito\Facturama\Resources;

use Asciito\Facturama\Attributes\Endpoint;
use Asciito\Facturama\Data\SubscriptionPlan;
use Asciito\Facturama\Resource;

/**
 * The Facturama account itself: its plan, its folio balance and its tax
 * profile. No answer of this class carries a key nor a password.
 */
final class Account extends Resource
{
    #[Endpoint('GET', '/SuscriptionPlan', 'SuscriptionPlan_Get')]
    public function subscriptionPlan(): SubscriptionPlan
    {
        return SubscriptionPlan::fromArray((array) $this->send(__FUNCTION__)->json());
    }

    /**
     * Obtiene la Información Fiscal de la cuenta.
     *
     * The sandbox answers FiscalRegime, ComercialName, Rfc, TaxName, Email,
     * Phone, TaxAddress, IssuedIn, UrlLogo, Csd {Certificate,
     * PrivateKeyPassword} and Fiel {PrivateKeyPassword}. Csd and Fiel are
     * dropped before returning, so the password of a key never leaves this
     * method. Only the shape was recorded in the sandbox.
     *
     * @return array<string, mixed>
     */
    #[Endpoint('GET', '/TaxEntity', 'TaxEntity_GetInfo')]
    public function taxEntity(): array
    {
        $taxEntity = (array) $this->send(__FUNCTION__)->json();

        return array_diff_key($taxEntity, ['Csd' => true, 'Fiel' => true]);
    }

    /**
     * Actualiza una Entidad Fiscal. Answers 204. Not called in the sandbox:
     * it would change the test account.
     *
     * @param  array{
     *     FiscalRegime: string,
     *     ComercialName?: string,
     *     Rfc: string,
     *     TaxName: string,
     *     Email: string,
     *     OptionalEmail?: string,
     *     Phone?: string,
     *     TaxAddress: array<string, mixed>,
     *     PasswordSat?: string,
     * }  $taxEntity  PasswordSat is the password of the SAT portal.
     */
    #[Endpoint('PUT', '/TaxEntity', 'TaxEntity_Update', retry: false)]
    public function updateTaxEntity(#[\SensitiveParameter] array $taxEntity): void
    {
        $this->send(__FUNCTION__, options: $taxEntity);
    }

    /**
     * Cargar Logo. Answers 204. Not called in the sandbox: it would change
     * the test account.
     *
     * @param  string  $image  a URL or the image in base64
     * @param  string|null  $type  the type of the image, left out when null
     */
    #[Endpoint('PUT', '/TaxEntity/UploadLogo', 'TaxEntity_UploadImageLogo', retry: false)]
    public function uploadLogo(string $image, ?string $type = null): void
    {
        $this->send(__FUNCTION__, options: array_filter(
            ['Image' => $image, 'Type' => $type],
            fn (?string $value) => $value !== null,
        ));
    }

    /**
     * Sube los CSD al servidor de facturama. Answers 204. Not called in the
     * sandbox: it would change the test account.
     *
     * @param  string  $certificate  the certificate in base64, as Csd
     * @param  string  $privateKey  the private key in base64, as Csd
     */
    #[Endpoint('PUT', '/TaxEntity/UploadCsd', 'TaxEntity_UploadCsd', retry: false)]
    public function uploadCsd(
        string $certificate,
        #[\SensitiveParameter] string $privateKey,
        #[\SensitiveParameter] string $privateKeyPassword,
    ): void {
        $this->send(__FUNCTION__, options: [
            'Certificate' => $certificate,
            'PrivateKey' => $privateKey,
            'PrivateKeyPassword' => $privateKeyPassword,
        ]);
    }

    /**
     * Sube la FIEL al servidor de facturama. Answers 204. Not called in the
     * sandbox: it would change the test account.
     *
     * @param  string  $certificate  the certificate in base64, as Csd
     * @param  string  $privateKey  the private key in base64, as Csd
     */
    #[Endpoint('PUT', '/TaxEntity/UploadFiel', 'TaxEntity_UploadFiel', retry: false)]
    public function uploadFiel(
        string $certificate,
        #[\SensitiveParameter] string $privateKey,
        #[\SensitiveParameter] string $privateKeyPassword,
    ): void {
        $this->send(__FUNCTION__, options: [
            'Certificate' => $certificate,
            'PrivateKey' => $privateKey,
            'PrivateKeyPassword' => $privateKeyPassword,
        ]);
    }

    /**
     * Actualiza la informacion para su facturación (al momento de realizar
     * compras). The sandbox answers an empty list (the spec says one
     * BillingData object).
     *
     * @return list<array<string, mixed>>
     */
    #[Endpoint('GET', '/taxEntity/billing-data', 'TaxEntity_GetBillingData')]
    public function billingData(): array
    {
        /** @var list<array<string, mixed>> */
        return (array) $this->send(__FUNCTION__)->json();
    }
}
