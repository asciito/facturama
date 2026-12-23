<?php

namespace Asciito\Facturama\Resources;

use Asciito\Facturama\Attributes\Endpoint;
use Asciito\Facturama\Data\CatalogItem;
use Asciito\Facturama\Resource;

/**
 * The SAT catalogs as Facturama serves them.
 */
final class Catalogs extends Resource
{
    /**
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/Catalogs/ProductsOrServices', 'Catalogs_ProductsOrServices', query: ['keyword'])]
    public function productsOrServices(string $keyword): array
    {
        return $this->list(__FUNCTION__, ['keyword' => $keyword]);
    }

    /**
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/Catalogs/Units', 'Catalogs_Units', query: ['keyword'])]
    public function units(string $keyword): array
    {
        return $this->list(__FUNCTION__, ['keyword' => $keyword]);
    }

    /**
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/Catalogs/FiscalRegimens', 'Catalogs_FiscalRegimens', query: ['rfc'])]
    public function fiscalRegimens(string $rfc): array
    {
        return $this->list(__FUNCTION__, ['rfc' => $rfc]);
    }

    /**
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/Catalogs/CfdiUses', 'Catalogs_CfdiUses', query: ['keyword'])]
    public function cfdiUses(string $keyword): array
    {
        return $this->list(__FUNCTION__, ['keyword' => $keyword]);
    }

    /**
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/Catalogs/PaymentForms', 'Catalogs_PaymentForms')]
    public function paymentForms(): array
    {
        return $this->list(__FUNCTION__);
    }

    /**
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/Catalogs/PaymentMethods', 'Catalogs_PaymentMethods')]
    public function paymentMethods(): array
    {
        return $this->list(__FUNCTION__);
    }

    /**
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/Catalogs/PostalCodes', 'Catalogs_PostalCode', query: ['keyword'])]
    public function postalCodes(string $keyword): array
    {
        return $this->list(__FUNCTION__, ['keyword' => $keyword]);
    }

    /**
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/Catalogs/RelationTypes', 'Catalogs_RelationTypes')]
    public function relationTypes(): array
    {
        return $this->list(__FUNCTION__);
    }

    /**
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/Catalogs/Currencies', 'Catalogs_Currencies')]
    public function currencies(): array
    {
        return $this->list(__FUNCTION__);
    }

    /**
     * Sends the endpoint of the public method that calls it and reads the
     * items of the catalog.
     *
     * @param  array<string, string|null>  $query
     * @return list<CatalogItem>
     */
    private function list(string $method, array $query = []): array
    {
        $items = $this->send($method, options: $query)->json();

        return array_values(array_map(
            fn (mixed $item) => CatalogItem::fromArray((array) $item),
            is_array($items) ? $items : [],
        ));
    }

    /**
     * Reads the catalogs that answer `{Clave, Descripcion}` as `value` and
     * `name`.
     *
     * @return list<CatalogItem>
     */
    private function listClaveDescripcion(string $method): array
    {
        $items = $this->send($method)->json();

        return array_values(array_map(
            fn (mixed $item) => new CatalogItem(
                value: (string) ((array) $item)['Clave'],
                name: (string) ((array) $item)['Descripcion'],
            ),
            is_array($items) ? $items : [],
        ));
    }

    /**
     * Catalogo de Estados (MEX, USA, CAN) a partir del Pais
     *
     * Without a country it lists the states of several countries (95 in the
     * sandbox).
     *
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/catalogs/States', 'CatalogsForeignTrade_States', query: ['countryCode'])]
    public function states(?string $countryCode = null): array
    {
        return $this->list(__FUNCTION__, ['countryCode' => $countryCode]);
    }

    /**
     * Catalogo de Municipios a partir del Estado
     *
     * The state code of each municipality comes in `attributes['State']`.
     *
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/catalogs/Municipalities', 'CatalogsForeignTrade_Municipalities', query: ['stateCode'])]
    public function municipalities(?string $stateCode = null): array
    {
        return $this->list(__FUNCTION__, ['stateCode' => $stateCode]);
    }

    /**
     * Obtiene las Localidades
     *
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/catalogs/Localities', 'CatalogsForeignTrade_Localities', query: ['stateCode'])]
    public function localities(?string $stateCode = null): array
    {
        return $this->list(__FUNCTION__, ['stateCode' => $stateCode]);
    }

    /**
     * Obtiene las colonias a partir del codigo postal
     *
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/catalogs/Neighborhoods', 'CatalogsForeignTrade_Neighborhodds', query: ['postalCode'])]
    public function neighborhoods(string $postalCode): array
    {
        return $this->list(__FUNCTION__, ['postalCode' => $postalCode]);
    }

    /**
     * Catalogo de monedas
     *
     * The sandbox answers an empty list when a keyword is sent (`Mexico`,
     * `MEX`, `mex`); without it, the 250 countries.
     *
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/Catalogs/Countries', 'Catalogs_Countries', query: ['keyword'])]
    public function countries(?string $keyword = null): array
    {
        return $this->list(__FUNCTION__, ['keyword' => $keyword]);
    }

    /**
     * Catalogo de Tipos de Cfdi.
     *
     * The key of each type comes in `attributes['NameId']`.
     *
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/Catalogs/CfdiTypes', 'Catalogs_CfdiTypes')]
    public function cfdiTypes(): array
    {
        return $this->list(__FUNCTION__);
    }

    /**
     * Catalogo de los nombres que pueden establecer en el PDF (default 1 =
     * factura)
     *
     * The document type of each name comes in `attributes['Type']`.
     *
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/Catalogs/NameIds', 'Catalogs_NameIds')]
    public function nameIds(): array
    {
        return $this->list(__FUNCTION__);
    }

    /**
     * obtiene el catalogos de carta porte c_ClaveUnidadPeso
     *
     * Facturama answers `{Clave, Descripcion}`; they are read as `value` and
     * `name`.
     *
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/catalogs/cartaporte/ClaveUnidadPeso', 'Catalogs_GetCatalogCartaPorteClaveUnidadPeso')]
    public function cartaPorteWeightUnits(): array
    {
        return $this->listClaveDescripcion(__FUNCTION__);
    }

    /**
     * obtiene el catalogos de carta porte c_TipoEmbalaje
     *
     * Facturama answers `{Clave, Descripcion}`; they are read as `value` and
     * `name`.
     *
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/catalogs/cartaporte/TipoEmbalaje', 'Catalogs_GetCatalogCartaPorteTipoEmbalaje')]
    public function cartaPortePackagingTypes(): array
    {
        return $this->listClaveDescripcion(__FUNCTION__);
    }

    /**
     * obtiene el catalogos de carta porte c_MaterialPeligroso
     *
     * The keyword needs more than 3 characters; a shorter one is a 400
     * (`ValidationException`).
     *
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/catalogs/cartaporte/MaterialPeligroso', 'Catalogs_GetCatalogCartaPorteMaterialPeligroso', query: ['keyword'])]
    public function cartaPorteHazardousMaterials(string $keyword): array
    {
        return $this->list(__FUNCTION__, ['keyword' => $keyword]);
    }

    /**
     * Catalogo de bancos
     *
     * @return list<CatalogItem>
     */
    #[Endpoint('GET', '/catalogs/Banks', 'CatalogsPayroll_Banks')]
    public function banks(): array
    {
        return $this->list(__FUNCTION__);
    }
}
